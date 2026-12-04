<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Services\Ledger;

final class DashboardController
{
    public function index(): void
    {
        $cid = Auth::requireCompany();
        $monthStart = date('Y-m-01');
        $today = today();

        $sum = fn(string $dir, string $from) => (float)DB::val(
            "SELECT COALESCE(SUM(payable_total),0) FROM invoices WHERE company_id = ? AND direction = ? AND status = 'ONAYLI' AND issue_date >= ?",
            [$cid, $dir, $from]
        );
        $txSum = fn(string $type, string $from) => (float)DB::val(
            'SELECT COALESCE(SUM(amount),0) FROM transactions WHERE company_id = ? AND type = ? AND date >= ?',
            [$cid, $type, $from]
        );

        $balances = Ledger::contactBalances($cid);
        $receivable = array_sum(array_map(fn($b) => max(0, $b['bakiye']), $balances));
        $payable = array_sum(array_map(fn($b) => max(0, -$b['bakiye']), $balances));
        $accounts = Ledger::accountBalances($cid);

        // Son 12 ay satış/alış grafiği
        $from12 = date('Y-m-01', strtotime('-11 months', strtotime($monthStart)));
        $rows = DB::all(
            "SELECT SUBSTR(issue_date, 1, 7) AS ym, direction, SUM(line_ext_total) AS total
             FROM invoices WHERE company_id = ? AND status = 'ONAYLI' AND issue_date >= ?
             GROUP BY SUBSTR(issue_date, 1, 7), direction",
            [$cid, $from12]
        );
        $exp = DB::all(
            "SELECT SUBSTR(date, 1, 7) AS ym, SUM(amount) AS total FROM transactions
             WHERE company_id = ? AND type = 'gider' AND date >= ? GROUP BY SUBSTR(date, 1, 7)",
            [$cid, $from12]
        );
        $months = [];
        $trMonths = ['Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'];
        for ($i = 0; $i < 12; $i++) {
            $ts = strtotime("+$i months", strtotime($from12));
            $months[date('Y-m', $ts)] = ['label' => $trMonths[(int)date('n', $ts) - 1] . ' ' . date('y', $ts), 'satis' => 0, 'alis' => 0, 'gider' => 0];
        }
        foreach ($rows as $r) {
            if (isset($months[$r['ym']])) {
                $months[$r['ym']][$r['direction']] = round((float)$r['total'], 2);
            }
        }
        foreach ($exp as $r) {
            if (isset($months[$r['ym']])) {
                $months[$r['ym']]['gider'] = round((float)$r['total'], 2);
            }
        }

        $recent = DB::all(
            "SELECT i.id, i.number, i.issue_date, i.direction, i.doc_type, i.payable_total, i.status, i.ebelge_status, i.currency, c.title AS contact
             FROM invoices i JOIN contacts c ON c.id = i.contact_id WHERE i.company_id = ? ORDER BY i.issue_date DESC, i.id DESC LIMIT 8",
            [$cid]
        );
        $ebCounts = DB::all(
            "SELECT ebelge_status, COUNT(*) AS cnt FROM invoices WHERE company_id = ? AND direction = 'satis' AND ebelge_status IS NOT NULL GROUP BY ebelge_status",
            [$cid]
        );
        $pendingEb = (int)DB::val("SELECT COUNT(*) FROM invoices WHERE company_id = ? AND direction='satis' AND status='ONAYLI' AND ebelge_status IN ('KUYRUKTA','HATA')", [$cid]);
        $drafts = (int)DB::val("SELECT COUNT(*) FROM invoices WHERE company_id = ? AND status='TASLAK'", [$cid]);
        $lowStock = DB::all('SELECT id, name, stock_qty, critical_qty, unit_code FROM products WHERE company_id = ? AND track_stock = 1 AND is_active = 1 AND stock_qty <= critical_qty ORDER BY stock_qty LIMIT 6', [$cid]);

        // Vadesi geçmiş alacaklar: vadesi geçmiş faturası olan ve bakiyesi pozitif cariler
        $overdue = DB::all(
            "SELECT c.id, c.title, MIN(i.due_date) AS oldest_due, COUNT(i.id) AS cnt
             FROM invoices i JOIN contacts c ON c.id = i.contact_id
             WHERE i.company_id = ? AND i.direction = 'satis' AND i.status = 'ONAYLI' AND i.due_date < ?
             GROUP BY c.id, c.title",
            [$cid, $today]
        );
        $overdue = array_values(array_filter(array_map(function ($o) use ($balances) {
            $o['balance'] = $balances[$o['id']]['bakiye'] ?? 0;
            return $o;
        }, $overdue), fn($o) => $o['balance'] > 0.01));
        usort($overdue, fn($a, $b) => $b['balance'] <=> $a['balance']);

        view('dashboard/index', [
            'title'      => 'Gösterge Paneli',
            'kpi'        => [
                'sales_month'     => $sum('satis', $monthStart),
                'purchases_month' => $sum('alis', $monthStart),
                'collected_month' => $txSum('tahsilat', $monthStart),
                'expense_month'   => $txSum('gider', $monthStart),
                'receivable'      => $receivable,
                'payable'         => $payable,
                'cash_total'      => array_sum(array_column($accounts, 'balance')),
            ],
            'accounts'   => $accounts,
            'chart'      => array_values($months),
            'recent'     => $recent,
            'ebCounts'   => array_column($ebCounts, 'cnt', 'ebelge_status'),
            'pendingEb'  => $pendingEb,
            'drafts'     => $drafts,
            'lowStock'   => $lowStock,
            'overdue'    => array_slice($overdue, 0, 6),
        ]);
    }
}
