<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\StockMovementLine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockMovementController extends Controller
{
    public function index()
    {
        return StockMovement::with('lines.product','lines.unit','motif','creator')
            ->latest()->paginate(20);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'motif_id' => ['required','exists:motifs,id'],
            'direction' => ['required','in:IN,OUT,TRANSFER'],
            'status' => ['sometimes','in:DRAFT,POSTED,CANCELED'],
            'reference' => ['nullable','string'],
            'note' => ['nullable','string'],

            'from_depot_id' => ['nullable','exists:depots,id'],
            'from_point_of_sale_id' => ['nullable','exists:point_of_sales,id'],
            'to_depot_id' => ['nullable','exists:depots,id'],
            'to_point_of_sale_id' => ['nullable','exists:point_of_sales,id'],

            'lines' => ['required','array','min:1'],
            'lines.*.product_id' => ['required','exists:products,id'],
            'lines.*.unit_id' => ['required','exists:units,id'],
            'lines.*.qty' => ['required','numeric','min:0.001'],
        ]);

        $data['created_by'] = $request->user()->id;
        $data['status'] = $data['status'] ?? 'POSTED';

        return DB::transaction(function () use ($data) {
            $movement = StockMovement::create($data);

            foreach ($data['lines'] as $l) {
                StockMovementLine::create([
                    'stock_movement_id' => $movement->id,
                    'product_id' => $l['product_id'],
                    'unit_id' => $l['unit_id'],
                    'qty' => $l['qty'],
                ]);
            }

            if ($movement->status === 'POSTED') {
                $this->applyMovement($movement->fresh('lines'));
            }

            return response()->json($movement->load('lines.product','lines.unit','motif'), 201);
        });
    }

    public function show(StockMovement $stockMovement)
    {
        return $stockMovement->load('lines.product','lines.unit','motif','creator');
    }

    public function update(Request $request, StockMovement $stockMovement)
    {
        $data = $request->validate([
            'status' => ['sometimes','in:DRAFT,POSTED,CANCELED'],
            'note' => ['nullable','string'],
        ]);

        // Simplification : pas de re-post/cancel avec rollback
        $stockMovement->update($data);

        if (($data['status'] ?? null) === 'POSTED') {
            $this->applyMovement($stockMovement->fresh('lines'));
        }

        return $stockMovement->fresh()->load('lines.product','lines.unit','motif');
    }

    public function destroy(StockMovement $stockMovement)
    {
        $stockMovement->delete();
        return response()->json(['message' => 'Supprimé.']);
    }

    private function applyMovement(StockMovement $m): void
    {
        foreach ($m->lines as $line) {

            // OUT: décrémenter from
            if (in_array($m->direction, ['OUT','TRANSFER'])) {
                $this->adjustStock(
                    productId: $line->product_id,
                    unitId: $line->unit_id,
                    depotId: $m->from_depot_id,
                    posId: $m->from_point_of_sale_id,
                    delta: -1 * $line->qty
                );
            }

            // IN: incrémenter to
            if (in_array($m->direction, ['IN','TRANSFER'])) {
                $this->adjustStock(
                    productId: $line->product_id,
                    unitId: $line->unit_id,
                    depotId: $m->to_depot_id,
                    posId: $m->to_point_of_sale_id,
                    delta: $line->qty
                );
            }
        }
    }

    private function adjustStock(int $productId, int $unitId, ?int $depotId, ?int $posId, float $delta): void
    {
        $bal = StockBalance::firstOrCreate([
            'product_id' => $productId,
            'unit_id' => $unitId,
            'depot_id' => $depotId,
            'point_of_sale_id' => $posId,
        ], [
            'qty' => 0
        ]);

        $bal->qty = $bal->qty + $delta;
        $bal->save();
    }
}
