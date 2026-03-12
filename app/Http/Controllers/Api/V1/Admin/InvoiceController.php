<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Services\InvoiceNumberGenerator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    /**
     * Émettre la facture (attribue invoice_number)
     */
    public function issue(Request $request, Sale $sale, InvoiceNumberGenerator $gen)
    {
        if ($sale->invoice_number) {
            return response()->json(['invoice_number' => $sale->invoice_number, 'invoice_status' => $sale->invoice_status]);
        }

        return DB::transaction(function () use ($sale, $gen) {
            $sale->update([
                'invoice_number' => $gen->next(),
                'invoice_status' => 'ISSUED',
            ]);

            return response()->json($sale->fresh());
        });
    }

    /**
     * Télécharger PDF facture
     */
    public function pdf(Request $request, Sale $sale)
    {
        $sale->load(['items.product','items.unit','currency','seller','pointOfSale']);

        $pdf = Pdf::loadView('pdf.invoice', compact('sale'));
        return $pdf->download(($sale->invoice_number ?? 'invoice').'.pdf');
    }
}
