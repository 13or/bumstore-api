<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\{
    Sale,
    SaleItem,
    ProductPrice,
    StockMovement,
    StockMovementLine,
    CashRegister,
    CashTransaction,
    Currency
};
use App\Services\PriceResolver;
use App\Services\CashBalanceService;
use App\Services\AccountingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Exports\SalesExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class SaleController extends Controller
{
    /**
     * 📋 LISTE DES VENTES (ADMIN)
     */
    public function index(Request $request)
    {
        // policy: viewAny si tu l’ajoutes; sinon role:ADMIN via middleware
        // $this->authorize('viewAny', Sale::class);

        return Sale::with(['items.product','items.unit','seller','pointOfSale','currency'])
            ->latest('sold_at')
            ->paginate(20);
    }

    /**
     * 🧾 VENTE DIRECTE PAR L'ADMIN
     * - Client passager: customer_name juste texte
     * - Origine stock: POS ou DEPOT (au moins 1)
     * - Paiement: paid_amount peut être 0 (crédit)
     */
    public function store(
        Request $request,
        PriceResolver $priceResolver,
        CashBalanceService $cashBalanceService,
        AccountingService $accounting
    ) {
        $this->authorize('create', Sale::class);

        $user = $request->user();

        $data = $request->validate([
            'customer_name' => ['nullable','string','max:255'],
            'currency_id' => ['required','exists:currencies,id'],
            'sale_type' => ['required','in:NORMAL,CREDIT'],
            'paid_amount' => ['nullable','numeric','min:0'],

            // Origine stock (au moins 1)
            'point_of_sale_id' => ['nullable','exists:point_of_sales,id'],
            'depot_id' => ['nullable','exists:depots,id'],

            'items' => ['required','array','min:1'],
            'items.*.product_id' => ['required','exists:products,id'],
            'items.*.unit_id' => ['required','exists:units,id'],
            'items.*.qty' => ['required','numeric','min:0.001'],
        ]);

        if (empty($data['point_of_sale_id']) && empty($data['depot_id'])) {
            abort(422, 'POS ou dépôt requis');
        }

        // Optionnel: forcer à choisir UNE origine (POS OU DEPOT) pour éviter ambiguïté
        if (!empty($data['point_of_sale_id']) && !empty($data['depot_id'])) {
            abort(422, 'Choisis soit POS soit dépôt, pas les deux.');
        }

        return DB::transaction(function () use (
            $data,
            $user,
            $priceResolver,
            $cashBalanceService,
            $accounting
        ) {
            $sale = Sale::create([
                'customer_name' => $data['customer_name'] ?? 'Client passager',
                'point_of_sale_id' => $data['point_of_sale_id'] ?? null,
                'seller_id' => $user->id,
                'currency_id' => $data['currency_id'],
                'sale_type' => $data['sale_type'],
                'paid_amount' => $data['paid_amount'] ?? 0,
                'status' => 'UNPAID',
                'total_amount' => 0,
                'sold_at' => now(),
            ]);

            $total = 0;

            foreach ($data['items'] as $item) {

                // ✅ Résolution du prix :
                // - si POS: PriceResolver (prix exact ou conversion depuis devise default)
                // - si DEPOT: on cherche prix depot exact; fallback devise default + conversion (même logique)
                $unitPrice = null;

                if (!empty($data['point_of_sale_id'])) {
                    $resolved = $priceResolver->resolvePosPrice(
                        productId: $item['product_id'],
                        unitId: $item['unit_id'],
                        pointOfSaleId: (int)$data['point_of_sale_id'],
                        requestedCurrencyId: (int)$data['currency_id'],
                        date: now()->toDateString(),
                    );
                    $unitPrice = (float)$resolved['unit_price'];
                } else {
                    // DEPOT: exact dans devise demandée
                    $exact = ProductPrice::where('product_id', $item['product_id'])
                        ->where('depot_id', $data['depot_id'])
                        ->where('unit_id', $item['unit_id'])
                        ->where('currency_id', $data['currency_id'])
                        ->where('is_active', true)
                        ->first();

                    if ($exact) {
                        $unitPrice = (float)$exact->price;
                    } else {
                        // fallback devise default + conversion (même principe que PriceResolver)
                        $defaultCurrencyId = Currency::where('is_default', true)->value('id');
                        if (!$defaultCurrencyId) abort(422, 'Aucune devise par défaut définie');

                        $base = ProductPrice::where('product_id', $item['product_id'])
                            ->where('depot_id', $data['depot_id'])
                            ->where('unit_id', $item['unit_id'])
                            ->where('currency_id', $defaultCurrencyId)
                            ->where('is_active', true)
                            ->first();

                        if (!$base) {
                            abort(422, "Prix introuvable au dépôt pour product_id={$item['product_id']}");
                        }

                        // On réutilise le convertisseur déjà dans PriceResolver via app()
                        $converter = app(\App\Services\CurrencyConverter::class);
                        $unitPrice = (float)$converter->convert(
                            (float)$base->price,
                            (int)$defaultCurrencyId,
                            (int)$data['currency_id'],
                            now()->toDateString()
                        );
                    }
                }

                if ($unitPrice === null || $unitPrice <= 0) {
                    abort(422, 'Prix invalide détecté');
                }

                $lineTotal = $unitPrice * (float)$item['qty'];
                $total += $lineTotal;

                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $item['product_id'],
                    'unit_id' => $item['unit_id'],
                    'qty' => $item['qty'],
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ]);
            }

            // Statut
            $paid = (float)$sale->paid_amount;
            $status = match (true) {
                $paid >= $total => 'PAID',
                $paid > 0 => 'PARTIAL',
                default => 'UNPAID',
            };

            if ($sale->sale_type === 'NORMAL') {
                // Si tu veux exiger paid == total, commente la ligne suivante
                $status = 'PAID';
            }

            $sale->update([
                'total_amount' => $total,
                'status' => $status,
            ]);

            // Stock OUT (mouvement)
            $movement = StockMovement::create([
                'motif_id' => 1, // motif "Vente"
                'created_by' => $user->id,
                'direction' => 'OUT',
                'from_point_of_sale_id' => $data['point_of_sale_id'] ?? null,
                'from_depot_id' => $data['depot_id'] ?? null,
                'status' => 'POSTED',
                'reference' => 'SALE-' . $sale->id,
                'moved_at' => now(),
            ]);

            $sale->load('items');

            foreach ($sale->items as $line) {
                StockMovementLine::create([
                    'stock_movement_id' => $movement->id,
                    'product_id' => $line->product_id,
                    'unit_id' => $line->unit_id,
                    'qty' => $line->qty,
                ]);
            }

            // Caisse (si payé > 0)
            if ($sale->paid_amount > 0) {

                $cashRegister = !empty($data['point_of_sale_id'])
                    ? CashRegister::where('type', 'POS')
                        ->where('point_of_sale_id', $data['point_of_sale_id'])
                        ->firstOrFail()
                    : CashRegister::where('type', 'GENERAL')
                        ->firstOrFail();

                $tx = CashTransaction::create([
                    'cash_register_id' => $cashRegister->id,
                    'motif_id' => 2, // "Vente"
                    'currency_id' => $sale->currency_id,
                    'created_by' => $user->id,
                    'direction' => 'IN',
                    'amount' => $sale->paid_amount,
                    'reference' => 'SALE-' . $sale->id,
                    'referenceable_type' => Sale::class,
                    'referenceable_id' => $sale->id,
                    'transacted_at' => now(),
                ]);

                // ✅ Multi-caisses par devise
                $cashBalanceService->apply($tx);

                // ✅ Journal comptable auto (encaissement)
                $accounting->postSaleCashIn([
                    'amount' => (float)$sale->paid_amount,
                    'currency_id' => (int)$sale->currency_id,
                    'created_by' => (int)$user->id,
                    'reference' => 'SALE-' . $sale->id,
                    'description' => 'Encaissement vente',
                    'point_of_sale_id' => $sale->point_of_sale_id,
                ]);
            }

            return $sale->fresh()->load(['items.product','items.unit','currency','seller','pointOfSale']);
        });
    }

    /**
     * 📤 Export Excel
     */
    public function exportSalesExcel()
    {
        return Excel::download(new SalesExport, 'sales.xlsx');
    }

    /**
     * 📄 Export PDF (attention mémoire)
     */
    public function exportSalesPdf(Request $request)
    {
        // Option simple: limiter
        $sales = Sale::with(['items.product','seller','pointOfSale','currency'])
            ->latest('sold_at')
            ->limit(500)
            ->get();

        $pdf = Pdf::loadView('reports.sales', compact('sales'));
        return $pdf->download('sales.pdf');
    }
}
