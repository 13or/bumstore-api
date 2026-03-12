<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use App\Models\LedgerAccount;

class LedgerAccountController extends Controller
{
    use AuthorizesRequests;

    /**
     * 📋 LISTE DES COMPTES COMPTABLES
     * GET /admin/ledger-accounts
     */
    public function index()
    {
        $this->authorize('cash.manage', LedgerAccount::class);

        return LedgerAccount::orderBy('code')
            ->get();
    }

    /**
     * ➕ CRÉER UN COMPTE COMPTABLE
     * POST /admin/ledger-accounts
     */
    public function store(Request $request)
    {
        $this->authorize('cash.manage', LedgerAccount::class);

        $data = $request->validate([
            'code'      => ['required', 'string', 'max:20', 'unique:ledger_accounts,code'],
            'name'      => ['required', 'string', 'max:255'],
            'type'      => ['required', 'in:ASSET,LIABILITY,EQUITY,INCOME,EXPENSE'],
            'is_active' => ['boolean'],
        ]);

        return LedgerAccount::create([
            'code'      => $data['code'],
            'name'      => $data['name'],
            'type'      => $data['type'],
            'is_active' => $data['is_active'] ?? true,
        ]);
    }

    /**
     * ✏️ METTRE À JOUR UN COMPTE COMPTABLE
     * PUT /admin/ledger-accounts/{ledgerAccount}
     */
    public function update(Request $request, LedgerAccount $ledgerAccount)
    {
        $this->authorize('cash.manage', $ledgerAccount);

        $data = $request->validate([
            'name'      => ['sometimes', 'string', 'max:255'],
            'type'      => ['sometimes', 'in:ASSET,LIABILITY,EQUITY,INCOME,EXPENSE'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        // 🔒 Sécurité : on ne change JAMAIS le code d’un compte existant
        unset($data['code']);

        $ledgerAccount->update($data);

        return $ledgerAccount;
    }
}
