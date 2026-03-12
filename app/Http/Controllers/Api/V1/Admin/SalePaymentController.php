<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\{
    Sale,
    CashRegister,
    CashTransaction
};
use App\Services\CashBalanceService;
use App\Services\AccountingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalePaymentController extends Controller
{
    /**
     * 💰 Encaisser une vente à crédit
     */
    public function pay(
        Request $request,
        Sale $sale,
        CashBalanceService $cashBalanceService,
        AccountingService $accounting
    ) {
        // 🔐 Authorization (policy SalePolicy@update)
        $this->authorize('update', $sale);

        // 🔒 Règles métier
        if ($sale->sale_type !== 'CREDIT') {
            abort(422, 'Cette vente n’est pas une vente à crédit');
        }

        if (!in_array($sale->status, ['UNPAID','PARTIAL'], true)) {
            abort(422, 'Cette vente ne peut plus être encaissée');
        }

        $data = $request->validate([
            'amount' => ['required','numeric','min:0.01'],
        ]);

        return DB::transaction(function () use (
            $sale,
            $data,
            $request,
            $cashBalanceService,
            $accounting
        ) {
            // Reste dû
            $remaining = (float)$sale->total_amount - (float)$sale->paid_amount;

            if ($remaining <= 0) {
                abort(422, 'Cette vente est déjà soldée');
            }

            // Montant encaissé plafonné
            $amount = min((float)$data['amount'], $remaining);

            /**
             * 1️⃣ CAISSE (POS ou GÉNÉRALE)
             */
            $cashRegister = $sale->point_of_sale_id
                ? CashRegister::where('type','POS')
                    ->where('point_of_sale_id', $sale->point_of_sale_id)
                    ->firstOrFail()
                : CashRegister::where('type','GENERAL')
                    ->firstOrFail();

            $tx = CashTransaction::create([
                'cash_register_id' => $cashRegister->id,
                'motif_id' => 7, // Encaissement crédit vente
                'currency_id' => $sale->currency_id,
                'created_by' => $request->user()->id,
                'direction' => 'IN',
                'amount' => $amount,
                'reference' => 'SALE-PAY-' . $sale->id,
                'referenceable_type' => Sale::class,
                'referenceable_id' => $sale->id,
                'transacted_at' => now(),
            ]);

            // 🏦 Mise à jour solde caisse (multi-devise)
            $cashBalanceService->apply($tx);

            /**
             * 2️⃣ STATUT DE LA VENTE
             */
            $newPaid = (float)$sale->paid_amount + $amount;

            $sale->update([
                'paid_amount' => $newPaid,
                'status' => $newPaid >= (float)$sale->total_amount ? 'PAID' : 'PARTIAL',
            ]);

            /**
             * 3️⃣ JOURNAL COMPTABLE AUTOMATIQUE
             * Débit: Caisse
             * Crédit: Clients / Ventes (selon ton plan comptable)
             */
            $accounting->postSaleCashIn([
                'amount' => $amount,
                'currency_id' => (int)$sale->currency_id,
                'created_by' => (int)$request->user()->id,
                'reference' => 'SALE-PAY-' . $sale->id,
                'description' => 'Encaissement vente à crédit',
                'point_of_sale_id' => $sale->point_of_sale_id,
            ]);

            return response()->json([
                'message' => 'Paiement enregistré avec succès',
                'sale' => $sale->fresh(),
            ]);
        });
    }
}
