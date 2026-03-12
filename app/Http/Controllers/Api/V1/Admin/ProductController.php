<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        return Product::with('category')->orderBy('id')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category_id' => ['required','exists:categories,id'],
            'sku' => ['nullable','string','max:100', 'unique:products,sku'], // nullable
            'name' => ['required','string','max:255'],
            'description' => ['nullable','string'],
            'image' => ['nullable','image','max:2048'],
            'is_active' => ['sometimes','boolean'],
        ]);

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('products', 'public');
            $data['image_path'] = $path;
        }

        $product = Product::create($data);

        return response()->json($product->load('category'), 201);
    }

    public function show(Product $product)
    {
        return $product->load('category','prices.currency','prices.unit','prices.pointOfSale','prices.depot');
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'category_id' => ['sometimes','exists:categories,id'],
            'sku' => ['sometimes','string','max:100', Rule::unique('products','sku')->ignore($product->id)],
            'name' => ['sometimes','string','max:255'],
            'description' => ['nullable','string'],
            'image' => ['nullable','image','max:2048'],
            'is_active' => ['sometimes','boolean'],
        ]);

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('products', 'public');
            $data['image_path'] = $path;
        }

        $product->update($data);

        return $product->fresh()->load('category');
    }

    public function destroy(Product $product)
    {
        $product->delete();
        return response()->json(['message' => 'Supprimé.']);
    }
}
