<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Motif;
use Illuminate\Http\Request;

class MotifController extends Controller
{
    public function index()
    {
        return Motif::orderBy('domain')->orderBy('name')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'domain' => ['required','in:STOCK,CASH'],
            'type' => ['required','in:IN,OUT,TRANSFER'],
            'name' => ['required'],
        ]);

        return Motif::create($data);
    }

    public function update(Request $request, Motif $motif)
    {
        $motif->update($request->validate([
            //'domain' => ['required','in:STOCK,CASH'],
            'name' => ['sometimes'],
            //'type' => ['required','in:IN,OUT,TRANSFER'],
            'is_active' => ['sometimes','boolean'],
        ]));

        return $motif;
    }
}
