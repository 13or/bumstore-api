<?php

namespace App\Imports;

use App\Models\Product;
use App\Models\ProductPrice;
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

class ProductsImport implements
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

            // 1️⃣ Produit
            $product = Product::firstOrCreate(
                [
                    'sku' => $row['sku'] ?? null,
                ],
                [
                    'category_id' => $row['category_id'],
                    'name'        => $row['name'],
                    'description' => $row['description'] ?? null,
                    'is_active'   => $row['is_active'] ?? true,
                ]
            );

            // 2️⃣ Prix
            ProductPrice::create([
                'product_id'       => $product->id,
                'unit_id'          => $row['unit_id'],
                'currency_id'      => $row['currency_id'],
                'price'            => $row['price'],
                'depot_id'         => $row['depot_id'] ?? null,
                'point_of_sale_id' => $row['point_of_sale_id'] ?? null,
                'is_active'        => true,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            '*.category_id' => ['required','exists:categories,id'],
            '*.name'        => ['required'],
            '*.unit_id'     => ['required','exists:units,id'],
            '*.currency_id' => ['required','exists:currencies,id'],
            '*.price'       => ['required','numeric','min:0'],
            '*.depot_id'    => ['nullable','exists:depots,id'],
            '*.point_of_sale_id' => ['nullable','exists:point_of_sales,id'],
        ];
    }
}
