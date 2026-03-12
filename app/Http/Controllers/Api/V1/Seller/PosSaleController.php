<?php

namespace App\Http\Controllers\Api\V1\Seller;

use App\Http\Controllers\Controller;
use App\Models\{
    Sale,
    SaleItem,
    ProductPrice,
    StockMovement,
    StockMovementLine,
    CashTransaction,
    CashRegister,
    StockBalance
};
use App\Services\PriceResolver;
use App\Services\AccountingService;
use App\Services\CashBalanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PosSaleController extends Controller
{
    // ================= PRODUCTS =================

    public function products(Request $request)
    {
        $user = $request->user();
        $posId = $user?->point_of_sale_id;

        if (!$posId) {
            return response()->json([
                'message' => 'Aucun point de vente assigné à cet utilisateur.'
            ], 422);
        }

        $prices = ProductPrice::query()
            ->select(['id','product_id','currency_id','unit_id','price'])
            ->where('point_of_sale_id', $posId)
            ->where('is_active', true)
            ->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->with([
                'product:id,category_id,sku,name,image_path',
                'product.category:id,name',
                'currency:id,code',
                'unit:id,name',
            ])
            ->get();

        $products = $prices->pluck('product')->unique('id')->values();

        return response()->json([
            'products' => $products,
            'prices' => $prices->map(fn ($pp) => [
                'id' => $pp->id,
                'product_id' => $pp->product_id,
                'price' => $pp->price,
                'currency' => [
                    'id' => $pp->currency?->id,
                    'code' => $pp->currency?->code,
                ],
                'unit' => [
                    'id' => $pp->unit?->id,
                    'name' => $pp->unit?->name,
                ],
            ]),
        ]);
    }

    // ================= STOCK =================

    public function stock(Request $request)
    {
        $user = $request->user();
        $posId = $user?->point_of_sale_id;

        if (!$posId) {
            return response()->json([
                'message' => 'Aucun point de vente assigné à cet utilisateur.'
            ], 422);
        }

        return StockBalance::where('point_of_sale_id', $posId)
            ->with([
                'product:id,sku,name,image_path,is_active',
                'unit:id,name',
                'pointOfSale:id,name,code',
            ])
            ->orderByDesc('qty')
            ->get();
    }

    // ================= SALE =================

    public function store(
        Request $request,
        PriceResolver $priceResolver,
        AccountingService $accounting,
        CashBalanceService $cashBalanceService
    ) {
        $user = $request->user();

        if (!$user->point_of_sale_id) {
            abort(422, 'Vendeur non affecté à un point de vente');
        }

        $data = $request->validate([
            'client_name' => ['nullable','string','max:255'],
            'currency_id' => ['required','exists:currencies,id'],
            'sale_type' => ['required','in:NORMAL,CREDIT'],
            'paid_amount' => ['nullable','numeric','min:0'],
            'items' => ['required','array','min:1'],
            'items.*.product_id' => ['required','exists:products,id'],
            'items.*.unit_id' => ['required','exists:units,id'],
            'items.*.qty' => ['required','numeric','min:0.001'],
        ]);

        return DB::transaction(function () use (
            $data,
            $user,
            $priceResolver,
            $accounting,
            $cashBalanceService
        ) {

            // 1️⃣ Vente
            $sale = Sale::create([
                'client_name' => $data['client_name'] ?? 'Client passager',
                'point_of_sale_id' => $user->point_of_sale_id,
                'seller_id' => $user->id,
                'currency_id' => $data['currency_id'],
                'sale_type' => $data['sale_type'],
                'paid_amount' => $data['paid_amount'] ?? 0,
                'status' => 'UNPAID',
                'total_amount' => 0,
            ]);

            $total = 0;

            // 2️⃣ Lignes de vente
            foreach ($data['items'] as $item) {

                $resolved = $priceResolver->resolvePosPrice(
                    $item['product_id'],
                    $item['unit_id'],
                    $user->point_of_sale_id,
                    $data['currency_id']
                );

                if (!$resolved || $resolved['unit_price'] <= 0) {
                    abort(422, 'Prix non défini pour ce produit');
                }

                $lineTotal = $resolved['unit_price'] * $item['qty'];
                $total += $lineTotal;

                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $item['product_id'],
                    'unit_id' => $item['unit_id'],
                    'qty' => $item['qty'],
                    'unit_price' => $resolved['unit_price'],
                    'line_total' => $lineTotal,
                ]);
            }

            $sale->update([
                'total_amount' => $total,
                'status' => $sale->sale_type === 'NORMAL' ? 'PAID' : 'UNPAID',
            ]);

            // ================= 🔻 STOCK (CE QUI MANQUAIT) =================

            $movement = StockMovement::create([
                'motif_id' => 1, // Vente POS
                'created_by' => $user->id,
                'from_point_of_sale_id' => $user->point_of_sale_id,
                'direction' => 'OUT',
                'status' => 'POSTED',
                'reference' => 'SALE-' . $sale->id,
            ]);

            foreach ($sale->items as $line) {

                StockMovementLine::create([
                    'stock_movement_id' => $movement->id,
                    'product_id' => $line->product_id,
                    'unit_id' => $line->unit_id,
                    'qty' => $line->qty,
                ]);

                $stock = StockBalance::where('product_id', $line->product_id)
                    ->where('point_of_sale_id', $user->point_of_sale_id)
                    ->lockForUpdate()
                    ->first();

                if (!$stock || $stock->qty < $line->qty) {
                    abort(422, 'Stock insuffisant pour le produit');
                }

                $stock->update([
                    'qty' => $stock->qty - $line->qty,
                ]);
            }

            // ================= 💰 CAISSE + COMPTA =================

            if ($sale->paid_amount > 0) {

                $cashRegister = CashRegister::where('type','POS')
                    ->where('point_of_sale_id',$user->point_of_sale_id)
                    ->firstOrFail();

                $tx = CashTransaction::create([
                    'cash_register_id' => $cashRegister->id,
                    'motif_id' => 2,
                    'currency_id' => $sale->currency_id,
                    'created_by' => $user->id,
                    'direction' => 'IN',
                    'amount' => $sale->paid_amount,
                    'reference' => 'SALE-'.$sale->id,
                    'referenceable_type' => Sale::class,
                    'referenceable_id' => $sale->id,
                ]);

                $cashBalanceService->apply($tx);

                $accounting->postSaleCashIn([
                    'amount' => (float)$sale->paid_amount,
                    'currency_id' => (int)$sale->currency_id,
                    'created_by' => (int)$user->id,
                    'reference' => 'SALE-'.$sale->id,
                    'description' => 'Vente POS',
                    'point_of_sale_id' => $user->point_of_sale_id,
                ]);
            }

            return $sale->load('items.product','items.unit');
        });
    }

    // ================= REPORT =================

    public function report(Request $request)
    {
        $data = $request->validate([
            'from' => ['required','date'],
            'to' => ['required','date','after_or_equal:from'],
        ]);

        return Sale::where('point_of_sale_id',$request->user()->point_of_sale_id)
            ->whereBetween('sold_at', [
                Carbon::parse($data['from'])->startOfDay(),
                Carbon::parse($data['to'])->endOfDay()
            ])
            ->with([
                'items.product:id,name',
                'items.unit:id,name',
                'seller:id,name',
                'pointOfSale:id,name',
                'currency:id,code',
            ])
            ->orderByDesc('id')
            ->get();
    }
}
