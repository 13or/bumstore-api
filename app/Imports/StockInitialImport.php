<?php

namespace App\Imports;

use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\StockBalance;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\{
    ToCollection,
    WithHeadingRow,
    SkipsOnError,
    SkipsErrors,
    SkipsFailures,
    SkipsOnFailure,
    WithValidation
};

class StockInitialImport implements
    ToCollection,
    WithHeadingRow,
    WithValidation,
    SkipsOnFailure,
    SkipsOnError
{
    use SkipsFailures, SkipsErrors;

    public function collection(Collection $rows)
    {
        foreach ($rows as $row) {
            StockBalance::updateOrCreate(
                [
                    'product_id' => $row['product_id'],
                    'unit_id'    => $row['unit_id'],
                    'depot_id'   => $row['depot_id'] ?? null,
                    'point_of_sale_id' => $row['point_of_sale_id'] ?? null,
                ],
                [
                    'qty'     => $row['qty'],
                    'min_qty' => $row['min_qty'] ?? null,
                    'max_qty' => $row['max_qty'] ?? null,
                ]
            );
        }
    }

    public function rules(): array
    {
        return [
            '*.product_id' => ['required','exists:products,id'],
            '*.unit_id'    => ['required','exists:units,id'],
            '*.qty'        => ['required','numeric','min:0'],
        ];
    }
}
