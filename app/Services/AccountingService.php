<?php

namespace App\Services;

use App\Models\{
    JournalEntry,
    JournalLine,
    LedgerAccount,
    AccountingAccountMap
};
use Illuminate\Support\Facades\DB;

class AccountingService
{
    // 🔑 clés LOGIQUES (stables, configurables en DB)
    public const KEY_CASH_GENERAL = 'cash_general';
    public const KEY_CASH_POS     = 'cash_pos';
    public const KEY_SALES_REV    = 'sales_revenue';
    public const KEY_AP_SUPPLIER  = 'ap_supplier';

    /**
     * Récupère l'ID du compte comptable via le mapping DB
     */
    private function accountId(string $key): int
    {
        $map = AccountingAccountMap::with('account')
            ->where('key', $key)
            ->first();

        if (!$map) {
            abort(422, "Mapping comptable manquant pour la clé: {$key}");
        }

        if (!$map->account || !$map->account->is_active) {
            abort(422, "Compte comptable inactif pour la clé: {$key}");
        }

        return (int) $map->account->id;
    }

    /* ============================================================
     |  🟢 CAISSE – ENTRÉE MANUELLE (ADMIN)
     |  Débit: caisse | Crédit: compte de contrepartie
     ============================================================ */
    public function postCashIn(array $p): int
    {
        return DB::transaction(function () use ($p) {

            $entry = JournalEntry::create([
                'entry_date'  => now()->toDateString(),
                'reference'   => $p['reference'] ?? null,
                'description' => $p['description'] ?? 'Entrée caisse',
                'currency_id' => $p['currency_id'],
                'created_by'  => $p['created_by'],
            ]);

            $cashAccountId = $this->accountId(self::KEY_CASH_GENERAL);

            // 🔁 contrepartie = ventes par défaut
            $counterpartId = $this->accountId(self::KEY_SALES_REV);

            // Débit caisse
            JournalLine::create([
                'journal_entry_id' => $entry->id,
                'ledger_account_id'=> $cashAccountId,
                'debit'            => (float) $p['amount'],
                'credit'           => 0,
                'point_of_sale_id' => $p['point_of_sale_id'] ?? null,
            ]);

            // Crédit contrepartie
            JournalLine::create([
                'journal_entry_id' => $entry->id,
                'ledger_account_id'=> $counterpartId,
                'debit'            => 0,
                'credit'           => (float) $p['amount'],
                'point_of_sale_id' => $p['point_of_sale_id'] ?? null,
            ]);

            return $entry->id;
        });
    }

    /* ============================================================
     |  🔴 CAISSE – SORTIE MANUELLE (ADMIN)
     |  Débit: charge / fournisseur | Crédit: caisse
     ============================================================ */
    public function postCashOut(array $p): int
    {
        return DB::transaction(function () use ($p) {

            $entry = JournalEntry::create([
                'entry_date'  => now()->toDateString(),
                'reference'   => $p['reference'] ?? null,
                'description' => $p['description'] ?? 'Sortie caisse',
                'currency_id' => $p['currency_id'],
                'created_by'  => $p['created_by'],
            ]);

            $cashAccountId = $this->accountId(self::KEY_CASH_GENERAL);

            // 🔁 contrepartie = fournisseur / charge
            $counterpartId = $this->accountId(self::KEY_AP_SUPPLIER);

            // Débit contrepartie
            JournalLine::create([
                'journal_entry_id' => $entry->id,
                'ledger_account_id'=> $counterpartId,
                'debit'            => (float) $p['amount'],
                'credit'           => 0,
                'point_of_sale_id' => $p['point_of_sale_id'] ?? null,
            ]);

            // Crédit caisse
            JournalLine::create([
                'journal_entry_id' => $entry->id,
                'ledger_account_id'=> $cashAccountId,
                'debit'            => 0,
                'credit'           => (float) $p['amount'],
                'point_of_sale_id' => $p['point_of_sale_id'] ?? null,
            ]);

            return $entry->id;
        });
    }

    /* ============================================================
     |  💰 ENCAISSEMENT VENTE POS
     |  Débit: caisse | Crédit: ventes
     ============================================================ */
    public function postSaleCashIn(array $p): int
    {
        return DB::transaction(function () use ($p) {

            $entry = JournalEntry::create([
                'entry_date'  => now()->toDateString(),
                'reference'   => $p['reference'] ?? null,
                'description' => $p['description'] ?? 'Encaissement vente',
                'currency_id' => $p['currency_id'],
                'created_by'  => $p['created_by'],
            ]);

            $cashAccountId  = $this->accountId(self::KEY_CASH_GENERAL);
            $salesAccountId = $this->accountId(self::KEY_SALES_REV);

            JournalLine::create([
                'journal_entry_id' => $entry->id,
                'ledger_account_id'=> $cashAccountId,
                'debit'            => (float) $p['amount'],
                'credit'           => 0,
                'point_of_sale_id' => $p['point_of_sale_id'] ?? null,
            ]);

            JournalLine::create([
                'journal_entry_id' => $entry->id,
                'ledger_account_id'=> $salesAccountId,
                'debit'            => 0,
                'credit'           => (float) $p['amount'],
                'point_of_sale_id' => $p['point_of_sale_id'] ?? null,
            ]);

            return $entry->id;
        });
    }
}
