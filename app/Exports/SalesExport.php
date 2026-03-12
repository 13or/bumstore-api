<?php

namespace App\Exports;

use App\Models\Sale;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class SalesExport implements FromCollection, WithHeadings
{
    public function collection()
    {
        return Sale::select(
            'id',
            'customer_name',
            'total_amount',
            'paid_amount',
            'status',
            'sold_at'
        )->get();
    }

    public function headings(): array
    {
        return [
            'ID',
            'Client',
            'Total',
            'Payé',
            'Statut',
            'Date',
        ];
    }
}
