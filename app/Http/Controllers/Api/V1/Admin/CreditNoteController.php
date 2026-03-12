<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\{
    Sale, SaleItem,
    CreditNote, CreditNoteLine,
    CashRegister, CashTransaction,
    StockMovement, StockMovementLine
};
use App\Services\{
    AccountingService,
    CashBalanceService,
    CreditNoteNumberGenerator
};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CreditNoteController extends Controller
{
    /**
     * 📋 LISTE DES AVOIRS
     */
    public function index()
    {
        $this->authorize('viewAny', CreditNote::class);

        return CreditNote::with('sale','currency','creator')
            ->latest('issued_at')
            ->paginate(20);
    }

    /**
     * 🔍 DÉTAIL AVOIR
     */
    public function show(CreditNote $creditNote)
    {
        $this->authorize('view', $creditNote);

        return $creditNote->load(
            'lines.product',
            'lines.unit',
            'sale',
            'currency',
            'creator'
        );
    }

    /**
     * 🧾 CRÉER UN AVOIR (RETOUR VENTE)
     */
    public function store(
        Request $request,
        AccountingService $accounting,
        CashBalanceService $cashBalanceService,
        CreditNoteNumberGenerator $numberGenerator
    ) {
        $this->authorize('create', CreditNote::class);

        $data = $request->validate([
            'sale_id' => ['required','exists:sales,id'],
            'reason' => ['nullable','string','max:500'],

            'lines' => ['required','array','min:1'],
            'lines.*.sale_item_id' => ['required','exists:sale_items,id'],
            'lines.*.qty' => ['required','numeric','min:0.001'],

            'refund_amount' => ['nullable','numeric','min:0'],
        ]);

        $sale = Sale::with('items')->findOrFail($data['sale_id']);

        if (!$sale->point_of_sale_id) {
            abort(422, 'Impossible de retourner une vente sans POS');
        }

        return DB::transaction(function () use (
            $sale,
            $data,
            $request,
            $accounting,
            $cashBalanceService,
            $numberGenerator
        ) {
            // 🔢 Numéro CN sécurisé
            $number = $numberGenerator->next();

            $cn = CreditNote::create([
                'number' => $number,
                'sale_id' => $sale->id,
                'currency_id' => $sale->currency_id,
                'total_amount' => 0,
                'refunded_amount' => 0,
                'status' => 'ISSUED',
                'reason' => $data['reason'] ?? null,
                'created_by' => $request->user()->id,
                'issued_at' => now(),
            ]);

            $total = 0;

            /**
             * LIGNES AVOIR
             */
            foreach ($data['lines'] as $l) {
                /** @var SaleItem $saleItem */
                $saleItem = $sale->items->firstWhere('id', (int)$l['sale_item_id']);
                if (!$saleItem) {
                    abort(422, 'Ligne de vente invalide');
                }

                if ((float)$l['qty'] > (float)$saleItem->qty) {
                    abort(422, 'Quantité retournée supérieure à la quantité vendue');
                }

                $lineTotal = (float)$saleItem->unit_price * (float)$l['qty'];
                $total += $lineTotal;

                CreditNoteLine::create([
                    'credit_note_id' => $cn->id,
                    'product_id' => $saleItem->product_id,
                    'unit_id' => $saleItem->unit_id,
                    'qty' => $l['qty'],
                    'unit_price' => $saleItem->unit_price,
                    'line_total' => $lineTotal,
                ]);
            }

            $cn->update(['total_amount' => $total]);

            /**
             * 📦 STOCK IN (RETOUR POS)
             */
            $movement = StockMovement::create([
                'motif_id' => 8, // Motif "Retour vente"
                'created_by' => $request->user()->id,
                'to_point_of_sale_id' => $sale->point_of_sale_id,
                'direction' => 'IN',
                'status' => 'POSTED',
                'reference' => 'CREDITNOTE-' . $cn->id,
                'moved_at' => now(),
                'note' => 'Retour vente / avoir',
            ]);

            $cn->load('lines');

            foreach ($cn->lines as $line) {
                StockMovementLine::create([
                    'stock_movement_id' => $movement->id,
                    'product_id' => $line->product_id,
                    'unit_id' => $line->unit_id,
                    'qty' => $line->qty,
                ]);
            }

            /**
             * 💸 REMBOURSEMENT CASH (OPTIONNEL)
             */
            $refund = min((float)($data['refund_amount'] ?? 0), $total);

            if ($refund > 0) {

                $cashRegister = CashRegister::where('type','POS')
                    ->where('point_of_sale_id', $sale->point_of_sale_id)
                    ->firstOrFail();

                $tx = CashTransaction::create([
                    'cash_register_id' => $cashRegister->id,
                    'motif_id' => 9, // Remboursement client
                    'currency_id' => $sale->currency_id,
                    'created_by' => $request->user()->id,
                    'direction' => 'OUT',
                    'amount' => $refund,
                    'reference' => 'CREDITNOTE-' . $cn->id,
                    'referenceable_type' => CreditNote::class,
                    'referenceable_id' => $cn->id,
                    'transacted_at' => now(),
                ]);

                // 🏦 Mise à jour solde caisse (multi-devise)
                $cashBalanceService->apply($tx);

                // 📊 Journal comptable
                $accounting->postCreditNoteRefund([
                    'amount' => $refund,
                    'currency_id' => (int)$sale->currency_id,
                    'created_by' => (int)$request->user()->id,
                    'reference' => 'CREDITNOTE-' . $cn->id,
                    'description' => 'Remboursement client (avoir)',
                    'point_of_sale_id' => $sale->point_of_sale_id,
                ]);

                $cn->update([
                    'refunded_amount' => $refund,
                    'status' => $refund >= $total ? 'REFUNDED' : 'PARTIAL',
                ]);
            }

            return $cn->fresh()->load(
                'lines.product',
                'lines.unit',
                'sale',
                'currency',
                'creator'
            );
        });
    }
}
