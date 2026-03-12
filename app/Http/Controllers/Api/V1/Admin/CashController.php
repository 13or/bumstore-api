<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests; // ✅ AJOUT
use App\Models\{
    CashRegister,
    CashTransaction,
    Motif,
    CashBalance
};
use App\Services\CashBalanceService;
use App\Services\AccountingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CashController extends Controller
{
    use AuthorizesRequests; // ✅ OBLIGATOIRE
    /**
     * 📦 LISTE DES CAISSES
     */
    public function index()
    {
        $this->authorize('cash.manage', CashRegister::class);

        return CashRegister::with('balances.currency')
            ->withCount('transactions')
            ->orderBy('type')
            ->get();
    }

    /**
     * ➕ CRÉER UNE CAISSE
     */
    public function store(Request $request)
    {
        $this->authorize('cash.manage', CashRegister::class);

        $data = $request->validate([
            'type' => ['required','in:GENERAL,POS'],
            'point_of_sale_id' => ['nullable','exists:point_of_sales,id'],
            'name' => ['required','string','max:255'],
        ]);

        if ($data['type'] === 'POS' && empty($data['point_of_sale_id'])) {
            abort(422, 'Une caisse POS doit être liée à un point de vente');
        }

        if ($data['type'] === 'GENERAL' && !empty($data['point_of_sale_id'])) {
            abort(422, 'Une caisse générale ne doit pas être liée à un point de vente');
        }

        if ($data['type'] === 'POS') {
            $exists = CashRegister::where('type', 'POS')
                ->where('point_of_sale_id', $data['point_of_sale_id'])
                ->exists();

            if ($exists) {
                abort(
                    422,
                    'Une caisse POS existe déjà pour ce point de vente'
                );
            }
        }

        return CashRegister::create($data);
    }

    /**
     * 🔍 DÉTAIL CAISSE (transactions paginées)
     */
    public function show(CashRegister $cashRegister, Request $request)
    {
        $this->authorize('cash.manage', $cashRegister);

        return $cashRegister->load([
            'balances.currency',
            'transactions' => fn($q) =>
            $q->with('currency','creator')
                ->latest()
                ->paginate(30)
        ]);
    }

    /**
     * ✏️ METTRE À JOUR CAISSE
     */
    public function update(Request $request, CashRegister $cashRegister)
    {
        $this->authorize('cash.manage', $cashRegister);

        $cashRegister->update($request->validate([
            'name' => ['sometimes','string','max:255'],
            'is_active' => ['sometimes','boolean'],
        ]));

        return $cashRegister;
    }

    /**
     * 💸 ENTRÉE / SORTIE DE CAISSE
     */
    public function storeTransaction(
        Request $request,
        CashRegister $cashRegister,
        CashBalanceService $cashBalanceService,
        AccountingService $accounting
    ) {
        $this->authorize('cash.manage', $cashRegister);

        if (!$cashRegister->is_active) {
            abort(422, 'Caisse inactive');
        }

        $user = $request->user();

        $data = $request->validate([
            'motif_id' => ['required','exists:motifs,id'],
            'currency_id' => ['required','exists:currencies,id'],
            'direction' => ['required','in:IN,OUT'],
            'amount' => ['required','numeric','min:0.01'],
            'reference' => ['nullable','string','max:255'],
            'note' => ['nullable','string','max:500'],
        ]);

        $motif = Motif::findOrFail($data['motif_id']);

        if ($motif->domain !== 'CASH') {
            abort(422, 'Motif non valide pour la caisse');
        }

        // Vérifier solde suffisant en cas de sortie
        if ($data['direction'] === 'OUT') {
            $balance = CashBalance::where('cash_register_id', $cashRegister->id)
                ->where('currency_id', $data['currency_id'])
                ->value('balance');

            if ($balance === null || (float)$balance < (float)$data['amount']) {
                abort(422, 'Solde insuffisant pour cette devise');
            }
        }

        return DB::transaction(function () use (
            $data,
            $cashRegister,
            $user,
            $cashBalanceService,
            $accounting,
            $motif
        ) {
            $tx = CashTransaction::create([
                'cash_register_id' => $cashRegister->id,
                'motif_id' => $data['motif_id'],
                'currency_id' => $data['currency_id'],
                'created_by' => $user->id,
                'direction' => $data['direction'],
                'amount' => $data['amount'],
                'reference' => $data['reference'],
                'note' => $data['note'],
                'transacted_at' => now(),
            ]);

            // 🏦 Mise à jour solde caisse (multi-devise)
            $cashBalanceService->apply($tx);

            // 📊 Journal comptable automatique
            if ($data['direction'] === 'IN') {
                $accounting->postCashIn([
                    'amount' => (float)$data['amount'],
                    'currency_id' => (int)$data['currency_id'],
                    'created_by' => (int)$user->id,
                    'reference' => 'CASH-IN-' . $tx->id,
                    'description' => $motif->name,
                    'point_of_sale_id' => $cashRegister->point_of_sale_id,
                ]);
            } else {
                $accounting->postCashOut([
                    'amount' => (float)$data['amount'],
                    'currency_id' => (int)$data['currency_id'],
                    'created_by' => (int)$user->id,
                    'reference' => 'CASH-OUT-' . $tx->id,
                    'description' => $motif->name,
                    'point_of_sale_id' => $cashRegister->point_of_sale_id,
                ]);
            }

            return $tx->load('currency','creator','motif');
        });
    }
}
