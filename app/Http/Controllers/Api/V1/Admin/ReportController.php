<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\{
    Sale, Purchase, CashTransaction, StockBalance
};
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    /**
     * 📊 RAPPORT VENTES
     * Filtres: from, to, point_of_sale_id (optionnel), currency_id (optionnel), seller_id (optionnel)
     */
    public function sales(Request $request)
    {
        $data = $request->validate([
            'from' => ['required','date'],
            'to' => ['required','date','after_or_equal:from'],
            'point_of_sale_id' => ['nullable','exists:point_of_sales,id'],
            'currency_id' => ['nullable','exists:currencies,id'],
            'seller_id' => ['nullable','exists:users,id'],
        ]);

        $from = Carbon::parse($data['from'])->startOfDay();
        $to   = Carbon::parse($data['to'])->endOfDay();

        $q = Sale::query()
            ->with(['items.product','items.unit','seller','pointOfSale','currency'])
            ->whereBetween('sold_at', [$from, $to])
            ->where('status', '!=', 'CANCELED');

        if (!empty($data['point_of_sale_id'])) $q->where('point_of_sale_id', $data['point_of_sale_id']);
        if (!empty($data['currency_id'])) $q->where('currency_id', $data['currency_id']);
        if (!empty($data['seller_id'])) $q->where('seller_id', $data['seller_id']);

        $sales = $q->orderByDesc('sold_at')->get();

        // Résumé (par devise)
        $summary = $sales->groupBy('currency_id')->map(function ($rows) {
            return [
                'currency_id' => $rows->first()->currency_id,
                'currency' => $rows->first()->currency?->code,
                'count' => $rows->count(),
                'total_amount' => round($rows->sum('total_amount'), 2),
                'paid_amount' => round($rows->sum('paid_amount'), 2),
                'unpaid_amount' => round($rows->sum(fn($s) => max(0, $s->total_amount - $s->paid_amount)), 2),
            ];
        })->values();

        return response()->json([
            'filters' => [
                'from' => $from->toDateTimeString(),
                'to' => $to->toDateTimeString(),
                'point_of_sale_id' => $data['point_of_sale_id'] ?? null,
                'currency_id' => $data['currency_id'] ?? null,
                'seller_id' => $data['seller_id'] ?? null,
            ],
            'summary' => $summary,
            'data' => $sales,
        ]);
    }

    /**
     * 📊 RAPPORT ACHATS
     * Filtres: from, to, depot_id (optionnel), supplier_id (optionnel), currency_id (optionnel), status (optionnel)
     */
    public function purchases(Request $request)
    {
        $data = $request->validate([
            'from' => ['required','date'],
            'to' => ['required','date','after_or_equal:from'],
            'depot_id' => ['nullable','exists:depots,id'],
            'supplier_id' => ['nullable','exists:suppliers,id'],
            'currency_id' => ['nullable','exists:currencies,id'],
            'status' => ['nullable','string'], // DRAFT, POSTED, PARTIAL, PAID, CANCELED, RETURNED
        ]);

        $from = Carbon::parse($data['from'])->startOfDay();
        $to   = Carbon::parse($data['to'])->endOfDay();

        $q = Purchase::query()
            ->with(['items.product','items.unit','supplier','depot','currency','creator'])
            ->whereBetween('purchased_at', [$from, $to]);

        if (!empty($data['depot_id'])) $q->where('depot_id', $data['depot_id']);
        if (!empty($data['supplier_id'])) $q->where('supplier_id', $data['supplier_id']);
        if (!empty($data['currency_id'])) $q->where('currency_id', $data['currency_id']);
        if (!empty($data['status'])) $q->where('status', $data['status']);

        $purchases = $q->orderByDesc('purchased_at')->get();

        $summary = $purchases->groupBy('currency_id')->map(function ($rows) {
            return [
                'currency_id' => $rows->first()->currency_id,
                'currency' => $rows->first()->currency?->code,
                'count' => $rows->count(),
                'total_amount' => round($rows->sum('total_amount'), 2),
                'paid_amount' => round($rows->sum('paid_amount'), 2),
                'unpaid_amount' => round($rows->sum(fn($p) => max(0, $p->total_amount - $p->paid_amount)), 2),
            ];
        })->values();

        return response()->json([
            'filters' => [
                'from' => $from->toDateTimeString(),
                'to' => $to->toDateTimeString(),
                'depot_id' => $data['depot_id'] ?? null,
                'supplier_id' => $data['supplier_id'] ?? null,
                'currency_id' => $data['currency_id'] ?? null,
                'status' => $data['status'] ?? null,
            ],
            'summary' => $summary,
            'data' => $purchases,
        ]);
    }

    /**
     * 💰 RAPPORT CAISSE
     * Filtres: from, to, cash_register_id (optionnel), type (optionnel: GENERAL|POS), point_of_sale_id (optionnel), currency_id (optionnel)
     */
    public function cash(Request $request)
    {
        $data = $request->validate([
            'from' => ['required','date'],
            'to' => ['required','date','after_or_equal:from'],
            'cash_register_id' => ['nullable','exists:cash_registers,id'],
            'type' => ['nullable','in:GENERAL,POS'],
            'point_of_sale_id' => ['nullable','exists:point_of_sales,id'],
            'currency_id' => ['nullable','exists:currencies,id'],
            'direction' => ['nullable','in:IN,OUT'],
        ]);

        $from = Carbon::parse($data['from'])->startOfDay();
        $to   = Carbon::parse($data['to'])->endOfDay();

        $q = CashTransaction::query()
            ->with(['cashRegister','currency','motif','creator'])
            ->whereBetween('transacted_at', [$from, $to]);

        if (!empty($data['cash_register_id'])) {
            $q->where('cash_register_id', $data['cash_register_id']);
        } else {
            if (!empty($data['type'])) {
                $q->whereHas('cashRegister', fn($r) => $r->where('type', $data['type']));
            }
            if (!empty($data['point_of_sale_id'])) {
                $q->whereHas('cashRegister', fn($r) => $r->where('point_of_sale_id', $data['point_of_sale_id']));
            }
        }

        if (!empty($data['currency_id'])) $q->where('currency_id', $data['currency_id']);
        if (!empty($data['direction'])) $q->where('direction', $data['direction']);

        $rows = $q->orderByDesc('transacted_at')->get();

        $summary = $rows->groupBy('currency_id')->map(function ($items) {
            $in = $items->where('direction','IN')->sum('amount');
            $out = $items->where('direction','OUT')->sum('amount');
            return [
                'currency_id' => $items->first()->currency_id,
                'currency' => $items->first()->currency?->code,
                'in' => round($in, 2),
                'out' => round($out, 2),
                'net' => round($in - $out, 2),
                'count' => $items->count(),
            ];
        })->values();

        return response()->json([
            'filters' => [
                'from' => $from->toDateTimeString(),
                'to' => $to->toDateTimeString(),
                'cash_register_id' => $data['cash_register_id'] ?? null,
                'type' => $data['type'] ?? null,
                'point_of_sale_id' => $data['point_of_sale_id'] ?? null,
                'currency_id' => $data['currency_id'] ?? null,
                'direction' => $data['direction'] ?? null,
            ],
            'summary' => $summary,
            'data' => $rows,
        ]);
    }

    /**
     * 📦 RAPPORT STOCK DÉPÔT (min/max)
     * Filtres: depot_id (obligatoire), below_min (bool optionnel), above_max (bool optionnel)
     */
    public function stockDepot(Request $request)
    {
        $data = $request->validate([
            'depot_id' => ['required','exists:depots,id'],
            'below_min' => ['nullable','boolean'],
            'above_max' => ['nullable','boolean'],
        ]);

        $q = StockBalance::query()
            ->with(['product','unit','depot'])
            ->where('depot_id', $data['depot_id']);

        if (($data['below_min'] ?? false) === true) {
            $q->whereNotNull('min_qty')->whereColumn('qty','<','min_qty');
        }
        if (($data['above_max'] ?? false) === true) {
            $q->whereNotNull('max_qty')->whereColumn('qty','>','max_qty');
        }

        return $q->orderBy('product_id')->get();
    }

    /**
     * 📦 RAPPORT STOCK POS (min/max)
     * Filtres: point_of_sale_id (obligatoire), below_min (bool optionnel), above_max (bool optionnel)
     */
    public function stockPos(Request $request)
    {
        $data = $request->validate([
            'point_of_sale_id' => ['required','exists:point_of_sales,id'],
            'below_min' => ['nullable','boolean'],
            'above_max' => ['nullable','boolean'],
        ]);

        $q = StockBalance::query()
            ->with(['product','unit','pointOfSale'])
            ->where('point_of_sale_id', $data['point_of_sale_id']);

        if (($data['below_min'] ?? false) === true) {
            $q->whereNotNull('min_qty')->whereColumn('qty','<','min_qty');
        }
        if (($data['above_max'] ?? false) === true) {
            $q->whereNotNull('max_qty')->whereColumn('qty','>','max_qty');
        }

        return $q->orderBy('product_id')->get();
    }
}
