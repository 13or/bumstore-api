<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\JournalEntry;
use App\Exports\JournalExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class JournalController extends Controller
{
    use AuthorizesRequests; // ✅ OBLIGATOIRE
    /**
     * 📘 Journal comptable (consultation)
     */
    public function index(Request $request)
    {
        $this->authorize('accounting.manage', JournalEntry::class);

        $data = $request->validate([
            'from' => ['nullable','date'],
            'to' => ['nullable','date','after_or_equal:from'],
            'currency_id' => ['nullable','exists:currencies,id'],
            'ledger_account_id' => ['nullable','exists:ledger_accounts,id'],
            'point_of_sale_id' => ['nullable','exists:point_of_sales,id'],
            'depot_id' => ['nullable','exists:depots,id'],
        ]);

        $query = $this->baseQuery($data)
            ->orderBy('entry_date');

        return $query->paginate(20);
    }

    /**
     * 📤 Export Excel
     */
    public function exportExcel(Request $request)
    {
        $this->authorize('accounting.manage', JournalEntry::class);

        $data = $request->validate([
            'from' => ['required','date'],
            'to' => ['required','date','after_or_equal:from'],
            'currency_id' => ['nullable','exists:currencies,id'],
            'ledger_account_id' => ['nullable','exists:ledger_accounts,id'],
            'point_of_sale_id' => ['nullable','exists:point_of_sales,id'],
            'depot_id' => ['nullable','exists:depots,id'],
        ]);

        return Excel::download(
            new JournalExport($data),
            'journal_comptable_' . $data['from'] . '_' . $data['to'] . '.xlsx'
        );
    }

    /**
     * 📄 Export PDF
     */
    public function exportPdf(Request $request)
    {
        $this->authorize('accounting.manage', JournalEntry::class);

        $data = $request->validate([
            'from' => ['required','date'],
            'to' => ['required','date','after_or_equal:from'],
            'currency_id' => ['nullable','exists:currencies,id'],
            'ledger_account_id' => ['nullable','exists:ledger_accounts,id'],
            'point_of_sale_id' => ['nullable','exists:point_of_sales,id'],
            'depot_id' => ['nullable','exists:depots,id'],
        ]);

        $entries = $this->baseQuery($data)
            ->orderBy('entry_date')
            ->get();

        $pdf = Pdf::loadView('pdf.journal', [
            'entries' => $entries,
            'filters' => $data,
        ]);

        return $pdf->download(
            'journal_comptable_' . $data['from'] . '_' . $data['to'] . '.pdf'
        );
    }

    /**
     * 🔁 Query de base réutilisable (DRY)
     */
    private function baseQuery(array $data)
    {
        $query = JournalEntry::with([
            'currency',
            'creator',
            'lines.account',
        ]);

        if (!empty($data['from'])) {
            $query->whereDate('entry_date', '>=', $data['from']);
        }

        if (!empty($data['to'])) {
            $query->whereDate('entry_date', '<=', $data['to']);
        }

        if (!empty($data['currency_id'])) {
            $query->where('currency_id', $data['currency_id']);
        }

        if (!empty($data['ledger_account_id'])) {
            $query->whereHas('lines', fn ($q) =>
            $q->where('ledger_account_id', $data['ledger_account_id'])
            );
        }

        if (!empty($data['point_of_sale_id'])) {
            $query->whereHas('lines', fn ($q) =>
            $q->where('point_of_sale_id', $data['point_of_sale_id'])
            );
        }

        if (!empty($data['depot_id'])) {
            $query->whereHas('lines', fn ($q) =>
            $q->where('depot_id', $data['depot_id'])
            );
        }

        return $query;
    }
}
