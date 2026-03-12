<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\{
    Purchase, PurchaseItem,
    StockMovement, StockMovementLine,
    CashRegister, CashTransaction
};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    // Motifs (à adapter)
    private int $MOTIF_STOCK_PURCHASE_IN = 3;     // STOCK IN : Achat fournisseur
    private int $MOTIF_CASH_SUPPLIER_PAY = 4;     // CASH OUT : Paiement fournisseur
    private int $MOTIF_STOCK_PURCHASE_RETURN = 5; // STOCK OUT : Retour achat
    private int $MOTIF_CASH_REFUND_IN = 6;        // CASH IN : Remboursement fournisseur

    public function index()
    {
        return Purchase::with(['supplier','depot','currency','creator','items.product','items.unit'])
            ->latest()->paginate(20);
    }

    /**
     * 🧾 Créer achat (DRAFT) - pas de stock/caisse tant qu'on ne "poste" pas
     */
    public function store(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'supplier_id' => ['required','exists:suppliers,id'],
            'depot_id' => ['required','exists:depots,id'],
            'currency_id' => ['required','exists:currencies,id'],
            'reference' => ['nullable','string','max:100'],
            'note' => ['nullable','string'],

            'items' => ['required','array','min:1'],
            'items.*.product_id' => ['required','exists:products,id'],
            'items.*.unit_id' => ['required','exists:units,id'],
            'items.*.qty' => ['required','numeric','min:0.001'],
            'items.*.unit_cost' => ['required','numeric','min:0'],
        ]);

        return DB::transaction(function () use ($data, $user) {

            $purchase = Purchase::create([
                'supplier_id' => $data['supplier_id'],
                'depot_id' => $data['depot_id'],
                'currency_id' => $data['currency_id'],
                'reference' => $data['reference'] ?? null,
                'note' => $data['note'] ?? null,
                'total_amount' => 0,
                'paid_amount' => 0,
                'status' => 'DRAFT',
                'created_by' => $user->id,
            ]);

            $total = 0;
            foreach ($data['items'] as $it) {
                $lineTotal = $it['qty'] * $it['unit_cost'];
                $total += $lineTotal;

                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $it['product_id'],
                    'unit_id' => $it['unit_id'],
                    'qty' => $it['qty'],
                    'unit_cost' => $it['unit_cost'],
                    'line_total' => $lineTotal,
                ]);
            }

            $purchase->update(['total_amount' => $total]);

            return $purchase->load(['supplier','depot','currency','items.product','items.unit']);
        });
    }

    public function show(Purchase $purchase)
    {
        return $purchase->load(['supplier','depot','currency','creator','items.product','items.unit']);
    }

    /**
     * ✅ Poster (valider) l’achat : stock IN dépôt
     * Option: payer immédiatement en même temps (paid_amount)
     */
    public function postPurchase(Request $request, Purchase $purchase)
    {
        $user = $request->user();

        $data = $request->validate([
            'paid_amount' => ['nullable','numeric','min:0'], // paiement immédiat optionnel
        ]);

        if (!in_array($purchase->status, ['DRAFT'])) {
            return response()->json(['message' => 'Seuls les achats DRAFT peuvent être postés.'], 422);
        }

        return DB::transaction(function () use ($purchase, $user, $data) {

            // 1) Stock movement IN dépôt
            $movement = StockMovement::create([
                'motif_id' => $this->MOTIF_STOCK_PURCHASE_IN,
                'created_by' => $user->id,
                'to_depot_id' => $purchase->depot_id,
                'direction' => 'IN',
                'status' => 'POSTED',
                'reference' => 'PURCHASE-'.$purchase->id,
                'note' => 'Posting achat fournisseur',
            ]);

            $purchase->load('items');
            foreach ($purchase->items as $line) {
                StockMovementLine::create([
                    'stock_movement_id' => $movement->id,
                    'product_id' => $line->product_id,
                    'unit_id' => $line->unit_id,
                    'qty' => $line->qty,
                ]);
            }

            // 2) Update status (POSTED, PARTIAL, PAID) selon paiement immédiat
            $paidNow = (float)($data['paid_amount'] ?? 0);
            if ($paidNow > 0) {
                $this->createGeneralCashOut(
                    createdBy: $user->id,
                    currencyId: $purchase->currency_id,
                    amount: $paidNow,
                    reference: 'PURCHASE-'.$purchase->id,
                    referenceableType: Purchase::class,
                    referenceableId: $purchase->id
                );
            }

            $newPaid = min($purchase->total_amount, $purchase->paid_amount + $paidNow);
            $status = $this->computePayStatus($purchase->total_amount, $newPaid);

            $purchase->update([
                'paid_amount' => $newPaid,
                'status' => $status === 'UNPAID' ? 'POSTED' : $status, // POSTED si non payé
            ]);

            return $purchase->fresh()->load(['supplier','depot','currency','items.product','items.unit']);
        });
    }

    /**
     * 💰 Paiement ultérieur fournisseur (cash OUT général)
     */
    public function addPayment(Request $request, Purchase $purchase)
    {
        $user = $request->user();

        $data = $request->validate([
            'amount' => ['required','numeric','min:0.01'],
            'note' => ['nullable','string'],
        ]);

        if (!in_array($purchase->status, ['POSTED','PARTIAL','UNPAID','PAID'])) {
            return response()->json(['message' => 'Statut achat invalide pour paiement.'], 422);
        }
        if ($purchase->status === 'CANCELED') {
            return response()->json(['message' => 'Achat annulé, paiement interdit.'], 422);
        }

        return DB::transaction(function () use ($purchase, $user, $data) {

            $remaining = max(0, $purchase->total_amount - $purchase->paid_amount);
            if ($remaining <= 0) {
                return response()->json(['message' => 'Achat déjà totalement payé.'], 422);
            }

            $amount = min((float)$data['amount'], $remaining);

            $this->createGeneralCashOut(
                createdBy: $user->id,
                currencyId: $purchase->currency_id,
                amount: $amount,
                reference: 'PURCHASE-'.$purchase->id,
                referenceableType: Purchase::class,
                referenceableId: $purchase->id,
                note: $data['note'] ?? 'Paiement fournisseur'
            );

            $newPaid = $purchase->paid_amount + $amount;
            $status = $this->computePayStatus($purchase->total_amount, $newPaid);

            $purchase->update([
                'paid_amount' => $newPaid,
                'status' => $status,
            ]);

            return response()->json([
                'message' => 'Paiement enregistré.',
                'purchase' => $purchase->fresh(),
            ]);
        });
    }

    /**
     * 🔁 Retour achat (stock OUT dépôt) + option remboursement (cash IN)
     * payload:
     * - lines[]: product_id, unit_id, qty
     * - refund_amount (optionnel)
     */
    public function returnPurchase(Request $request, Purchase $purchase)
    {
        $user = $request->user();

        $data = $request->validate([
            'lines' => ['required','array','min:1'],
            'lines.*.product_id' => ['required','exists:products,id'],
            'lines.*.unit_id' => ['required','exists:units,id'],
            'lines.*.qty' => ['required','numeric','min:0.001'],
            'refund_amount' => ['nullable','numeric','min:0'],
            'note' => ['nullable','string'],
        ]);

        if (!in_array($purchase->status, ['POSTED','PARTIAL','PAID'])) {
            return response()->json(['message' => 'Retour possible seulement sur achat posté.'], 422);
        }

        return DB::transaction(function () use ($purchase, $user, $data) {

            // 1) Stock OUT dépôt (retour)
            $movement = StockMovement::create([
                'motif_id' => $this->MOTIF_STOCK_PURCHASE_RETURN,
                'created_by' => $user->id,
                'from_depot_id' => $purchase->depot_id,
                'direction' => 'OUT',
                'status' => 'POSTED',
                'reference' => 'PURCHASE-RETURN-'.$purchase->id,
                'note' => $data['note'] ?? 'Retour achat fournisseur',
            ]);

            foreach ($data['lines'] as $line) {
                StockMovementLine::create([
                    'stock_movement_id' => $movement->id,
                    'product_id' => $line['product_id'],
                    'unit_id' => $line['unit_id'],
                    'qty' => $line['qty'],
                ]);
            }

            // 2) Optionnel: remboursement (cash IN général)
            $refund = (float)($data['refund_amount'] ?? 0);
            if ($refund > 0) {
                $this->createGeneralCashIn(
                    createdBy: $user->id,
                    currencyId: $purchase->currency_id,
                    amount: $refund,
                    reference: 'PURCHASE-RETURN-'.$purchase->id,
                    referenceableType: Purchase::class,
                    referenceableId: $purchase->id,
                    note: $data['note'] ?? 'Remboursement retour achat'
                );
            }

            // 3) Marquer achat comme RETURNED (ou garde historique selon ton besoin)
            $purchase->update(['status' => 'RETURNED']);

            return response()->json([
                'message' => 'Retour achat effectué.',
                'purchase' => $purchase->fresh(),
            ]);
        });
    }

    // -----------------------
    // Helpers PRO
    // -----------------------

    private function computePayStatus(float $total, float $paid): string
    {
        if ($total <= 0) return 'PAID';
        if ($paid >= $total) return 'PAID';
        if ($paid > 0) return 'PARTIAL';
        return 'UNPAID';
    }

    private function createGeneralCashOut(
        int $createdBy,
        int $currencyId,
        float $amount,
        string $reference,
        string $referenceableType,
        int $referenceableId,
        ?string $note = null
    ): void {
        $register = CashRegister::where('type','GENERAL')->firstOrFail();

        CashTransaction::create([
            'cash_register_id' => $register->id,
            'motif_id' => $this->MOTIF_CASH_SUPPLIER_PAY,
            'currency_id' => $currencyId,
            'created_by' => $createdBy,
            'direction' => 'OUT',
            'amount' => $amount,
            'reference' => $reference,
            'note' => $note,
            'referenceable_type' => $referenceableType,
            'referenceable_id' => $referenceableId,
        ]);
    }

    private function createGeneralCashIn(
        int $createdBy,
        int $currencyId,
        float $amount,
        string $reference,
        string $referenceableType,
        int $referenceableId,
        ?string $note = null
    ): void {
        $register = CashRegister::where('type','GENERAL')->firstOrFail();

        CashTransaction::create([
            'cash_register_id' => $register->id,
            'motif_id' => $this->MOTIF_CASH_REFUND_IN,
            'currency_id' => $currencyId,
            'created_by' => $createdBy,
            'direction' => 'IN',
            'amount' => $amount,
            'reference' => $reference,
            'note' => $note,
            'referenceable_type' => $referenceableType,
            'referenceable_id' => $referenceableId,
        ]);
    }
}
