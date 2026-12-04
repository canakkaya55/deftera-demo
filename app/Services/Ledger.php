<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/**
 * Cari ve kasa/banka bakiyeleri.
 * Cari bakiye (+) => cari bize borçlu (alacağımız), (-) => biz cariye borçluyuz.
 */
final class Ledger
{
    public const TX_IN = ['tahsilat', 'gelir', 'virman_giris'];
    public const TX_OUT = ['odeme', 'gider', 'virman_cikis'];

    public const TX_LABELS = [
        'tahsilat'     => 'Tahsilat',
        'odeme'        => 'Ödeme',
        'gelir'        => 'Gelir',
        'gider'        => 'Gider / Masraf',
        'virman_giris' => 'Virman (Giriş)',
        'virman_cikis' => 'Virman (Çıkış)',
    ];

    /** Tüm carilerin bakiyeleri: [contact_id => ['borc'=>, 'alacak'=>, 'bakiye'=>]] */
    public static function contactBalances(int $companyId): array
    {
        $rows = DB::all(
            "SELECT contact_id,
                    SUM(CASE WHEN direction = 'satis' THEN payable_total ELSE 0 END) AS satis,
                    SUM(CASE WHEN direction = 'alis' THEN payable_total ELSE 0 END) AS alis
             FROM invoices WHERE company_id = ? AND status = 'ONAYLI' GROUP BY contact_id",
            [$companyId]
        );
        $tx = DB::all(
            "SELECT contact_id,
                    SUM(CASE WHEN type = 'tahsilat' THEN amount ELSE 0 END) AS tahsilat,
                    SUM(CASE WHEN type = 'odeme' THEN amount ELSE 0 END) AS odeme
             FROM transactions WHERE company_id = ? AND contact_id IS NOT NULL GROUP BY contact_id",
            [$companyId]
        );
        $out = [];
        foreach ($rows as $r) {
            $out[$r['contact_id']] = ['borc' => (float)$r['satis'], 'alacak' => (float)$r['alis']];
        }
        foreach ($tx as $r) {
            $out[$r['contact_id']] ??= ['borc' => 0.0, 'alacak' => 0.0];
            $out[$r['contact_id']]['alacak'] += (float)$r['tahsilat'];
            $out[$r['contact_id']]['borc'] += (float)$r['odeme'];
        }
        foreach ($out as &$o) {
            $o['bakiye'] = r2($o['borc'] - $o['alacak']);
        }
        return $out;
    }

    public static function contactBalance(int $companyId, int $contactId): array
    {
        return self::contactBalances($companyId)[$contactId] ?? ['borc' => 0.0, 'alacak' => 0.0, 'bakiye' => 0.0];
    }

    /** Cari hesap ekstresi (tarih sıralı, yürüyen bakiyeli) */
    public static function statement(int $companyId, int $contactId, ?string $from = null, ?string $to = null): array
    {
        $inv = DB::all(
            "SELECT id, issue_date AS date, direction, number, invoice_type, payable_total AS amount, created_at
             FROM invoices WHERE company_id = ? AND contact_id = ? AND status = 'ONAYLI'",
            [$companyId, $contactId]
        );
        $tx = DB::all(
            "SELECT t.id, t.date, t.type, t.amount, t.description, a.name AS account_name, t.created_at
             FROM transactions t JOIN accounts a ON a.id = t.account_id
             WHERE t.company_id = ? AND t.contact_id = ? AND t.type IN ('tahsilat','odeme')",
            [$companyId, $contactId]
        );
        $rows = [];
        foreach ($inv as $i) {
            $isSale = $i['direction'] === 'satis';
            $rows[] = [
                'date' => $i['date'], 'sort' => $i['created_at'], 'kind' => 'invoice', 'id' => $i['id'],
                'desc' => ($isSale ? 'Satış Faturası' : 'Alış Faturası') . ($i['invoice_type'] === 'IADE' ? ' (İade)' : '') . ' ' . ($i['number'] ?? ''),
                'borc' => $isSale ? (float)$i['amount'] : 0.0,
                'alacak' => $isSale ? 0.0 : (float)$i['amount'],
            ];
        }
        foreach ($tx as $t) {
            $isIn = $t['type'] === 'tahsilat';
            $rows[] = [
                'date' => $t['date'], 'sort' => $t['created_at'], 'kind' => 'tx', 'id' => $t['id'],
                'desc' => ($isIn ? 'Tahsilat' : 'Ödeme') . ' - ' . $t['account_name'] . ($t['description'] ? ' / ' . $t['description'] : ''),
                'borc' => $isIn ? 0.0 : (float)$t['amount'],
                'alacak' => $isIn ? (float)$t['amount'] : 0.0,
            ];
        }
        usort($rows, fn($a, $b) => [$a['date'], $a['sort']] <=> [$b['date'], $b['sort']]);

        $balance = 0.0;
        $opening = 0.0;
        $result = [];
        foreach ($rows as $r) {
            $balance = r2($balance + $r['borc'] - $r['alacak']);
            if ($from && $r['date'] < $from) {
                $opening = $balance;
                continue;
            }
            if ($to && $r['date'] > $to) {
                continue;
            }
            $r['bakiye'] = $balance;
            $result[] = $r;
        }
        return ['opening' => $opening, 'rows' => $result];
    }

    /** Kasa/Banka hesap bakiyeleri */
    public static function accountBalances(int $companyId): array
    {
        $rows = DB::all(
            "SELECT a.*,
                COALESCE((SELECT SUM(CASE WHEN t.type IN ('tahsilat','gelir','virman_giris') THEN t.amount ELSE -t.amount END)
                          FROM transactions t WHERE t.account_id = a.id), 0) AS movement
             FROM accounts a WHERE a.company_id = ? ORDER BY a.type, a.name",
            [$companyId]
        );
        foreach ($rows as &$r) {
            $r['balance'] = r2((float)$r['opening_balance'] + (float)$r['movement']);
        }
        return $rows;
    }
}
