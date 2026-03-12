<?php

namespace App\Exports;

use App\Models\JournalEntry;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class JournalExport implements FromCollection, WithHeadings
{
    public function __construct(private array $filters) {}

    public function collection()
    {
        $rows = [];

        $entries = JournalEntry::with('lines.account','currency')
            ->orderBy('entry_date')
            ->get();

        foreach ($entries as $entry) {
            foreach ($entry->lines as $line) {
                $rows[] = [
                    $entry->entry_date,
                    $entry->reference,
                    $line->account->code,
                    $line->account->name,
                    $line->debit,
                    $line->credit,
                    $entry->currency->code,
                ];
            }
        }

        return collect($rows);
    }

    public function headings(): array
    {
        return [
            'Date',
            'Référence',
            'Compte',
            'Libellé compte',
            'Débit',
            'Crédit',
            'Devise',
        ];
    }
}
