<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Imports\ProductsImport;
use App\Imports\StockInitialImport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ProductImportController extends Controller
{
    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required','file','mimes:xlsx,csv,xls']
        ]);

        Excel::import(new ProductsImport, $request->file('file'));

        return response()->json([
            'message' => 'Importation produits réussie'
        ]);
    }

    public function importInitStock(Request $request){
        $request->validate([
            'file' => ['required','file','mimes:xlsx,csv,xls']
        ]);

        Excel::import(new StockInitialImport, $request->file('file'));

        return response()->json([
            'message' => 'Importation du stock initial successfully'
        ]);
    }
}
