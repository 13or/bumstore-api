<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index()
    {
        return Category::with('children')
            ->withCount('products')
            ->orderBy('id')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required','string','max:255'],
            'parent_id' => ['nullable','exists:categories,id'],
        ]);

        $data['slug'] = Str::slug($data['name']);

        Category::create($data);
        return Category::with('children')->withCount('products')->orderBy('id')->get();
    }

    public function show(Category $category)
    {
        return $category->load('children','products');
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate([
            'name' => ['sometimes','string'],
            'parent_id' => ['nullable','exists:categories,id'],
            'is_active' => ['sometimes','boolean'],
        ]);

        if (isset($data['name'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $category->update($data);

        return Category::with('children')->withCount('products')->orderBy('id')->get();
    }

    public function destroy(Category $category)
    {
        if ($category->products()->exists()) {
            return response()->json([
                'message' => 'Impossible de supprimer : catégorie utilisée'
            ], 422);
        }

        $category->delete();
        return response()->json(['message'=>'Catégorie supprimée']);
    }
}
