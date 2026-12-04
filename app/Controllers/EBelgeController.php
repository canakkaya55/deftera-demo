<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Services\EBelge\EBelgeService;
use App\Services\Validator;
use RuntimeException;

final class EBelgeController
{
    /** Giden kutusu: e-Fatura / e-Arşiv gönderim merkezi */
    public function index(): void
    {
        $cid = Auth::requireCompany();
        $where = "i.company_id = ? AND i.direction = 'satis' AND i.doc_type IN ('EFATURA','EARSIV') AND i.status <> 'TASLAK'";
        $params = [$cid];
        $st = (string)input('st', '');
        if ($st === 'bekleyen') {
            $where .= " AND i.ebelge_status IN ('KUYRUKTA','HATA')";
        } elseif (in_array($st, ['GONDERILDI', 'BASARILI', 'KABUL', 'RED', 'IPTAL'], true)) {
            $where .= ' AND i.ebelge_status = ?';
            $params[] = $st;
        }
        if (in_array(input('doc'), ['EFATURA', 'EARSIV'], true)) {
            $where .= ' AND i.doc_type = ?';
            $params[] = input('doc');
        }
        $total = (int)DB::val("SELECT COUNT(*) FROM invoices i WHERE $where", $params);
        $pg = paginate($total, 25);
        $rows = DB::all(
            "SELECT i.*, c.title AS contact, c.vkn_tckn, c.efatura_alias FROM invoices i JOIN contacts c ON c.id = i.contact_id
             WHERE $where ORDER BY CASE WHEN i.ebelge_status IN ('KUYRUKTA','HATA') THEN 0 ELSE 1 END, i.issue_date DESC, i.id DESC
             LIMIT {$pg['per']} OFFSET {$pg['offset']}",
            $params
        );
        $counts = array_column(DB::all(
            "SELECT ebelge_status, COUNT(*) AS n FROM invoices WHERE company_id = ? AND direction='satis' AND doc_type IN ('EFATURA','EARSIV') AND status <> 'TASLAK' GROUP BY ebelge_status",
            [$cid]
        ), 'n', 'ebelge_status');
        $company = Auth::company();
        view('ebelge/index', [
            'title' => 'e-Belge Giden Kutusu', 'rows' => $rows, 'pg' => $pg, 'counts' => $counts, 'company' => $company,
            'providerName' => EBelgeService::provider($company)->name(),
        ]);
    }

    public function send(): void
    {
        require_post();
        $cid = Auth::requireCompany();
        $id = input_int('id');
        try {
            $r = EBelgeService::send($cid, $id);
            activity('e-Belge gönderimi', '#' . $id . ' ' . ($r['ok'] ? 'başarılı' : 'hatalı'));
            flash($r['ok'] ? 'success' : 'danger', nl2br(e($r['message'])), true);
        } catch (RuntimeException $e) {
            flash('danger', $e->getMessage());
        }
        back('ebelge');
    }

    public function sendBulk(): void
    {
        require_post();
        $cid = Auth::requireCompany();
        $ids = array_map('intval', (array)($_POST['ids'] ?? []));
        if (!$ids) {
            $ids = array_map('intval', array_column(DB::all(
                "SELECT id FROM invoices WHERE company_id = ? AND direction='satis' AND status='ONAYLI' AND ebelge_status IN ('KUYRUKTA','HATA')",
                [$cid]
            ), 'id'));
        }
        $ok = 0;
        $fail = [];
        foreach ($ids as $id) {
            try {
                $r = EBelgeService::send($cid, $id);
                if ($r['ok']) {
                    $ok++;
                } else {
                    $fail[] = '#' . $id . ': ' . strtok($r['message'], "\n");
                }
            } catch (RuntimeException $e) {
                $fail[] = '#' . $id . ': ' . $e->getMessage();
            }
        }
        activity('Toplu e-Belge gönderimi', "$ok başarılı, " . count($fail) . ' hatalı');
        if ($ok) {
            flash('success', "$ok belge başarıyla gönderildi.");
        }
        if ($fail) {
            flash('danger', 'Gönderilemeyen belgeler:<br>' . implode('<br>', array_map('e', array_slice($fail, 0, 10))), true);
        }
        if (!$ok && !$fail) {
            flash('info', 'Gönderilecek belge bulunamadı.');
        }
        redirect('ebelge');
    }

    public function query(): void
    {
        require_post();
        $cid = Auth::requireCompany();
        $id = input_int('id');
        if ($id) {
            try {
                $r = EBelgeService::query($cid, $id);
                flash('info', 'Durum: ' . $r['message']);
            } catch (RuntimeException $e) {
                flash('danger', $e->getMessage());
            }
            back('ebelge');
        }
        // Toplu durum güncelleme
        $ids = array_column(DB::all("SELECT id FROM invoices WHERE company_id = ? AND ebelge_status = 'GONDERILDI'", [$cid]), 'id');
        $changed = 0;
        foreach ($ids as $iid) {
            try {
                $r = EBelgeService::query($cid, (int)$iid);
                $changed += $r['status'] !== 'GONDERILDI' ? 1 : 0;
            } catch (RuntimeException) {
            }
        }
        flash('info', count($ids) . ' belge sorgulandı, ' . $changed . ' belgenin durumu güncellendi.');
        redirect('ebelge');
    }

    public function cancel(): void
    {
        require_post();
        $cid = Auth::requireCompany();
        $id = input_int('id');
        try {
            $r = EBelgeService::cancelArchive($cid, $id);
            activity('e-Arşiv iptal', '#' . $id);
            flash($r['ok'] ? 'success' : 'danger', $r['message']);
        } catch (RuntimeException $e) {
            flash('danger', $e->getMessage());
        }
        back('ebelge');
    }

    /** Gelen kutusu */
    public function inbox(): void
    {
        $cid = Auth::requireCompany();
        $rows = DB::all(
            "SELECT i.*, c.title AS contact, c.vkn_tckn FROM invoices i JOIN contacts c ON c.id = i.contact_id
             WHERE i.company_id = ? AND i.direction = 'alis' AND i.source = 'GELEN_EFATURA' ORDER BY i.created_at DESC, i.id DESC LIMIT 100",
            [$cid]
        );
        view('ebelge/inbox', ['title' => 'e-Belge Gelen Kutusu', 'rows' => $rows, 'company' => Auth::company()]);
    }

    /** UBL XML dosyası yükleyerek gelen faturayı içe aktarır */
    public function upload(): void
    {
        require_post();
        $cid = Auth::requireCompany();
        $files = $_FILES['xml'] ?? null;
        if (!$files || !is_array($files['name'])) {
            flash('danger', 'Dosya seçilmedi.');
            redirect('ebelge/inbox');
        }
        $maxBytes = (int)config('upload_max_kb', 2048) * 1024;
        $ok = 0;
        $lastId = null;
        foreach ($files['name'] as $i => $name) {
            if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                flash('danger', $name . ': yükleme hatası.');
                continue;
            }
            if ($files['size'][$i] > $maxBytes) {
                flash('danger', $name . ': dosya çok büyük.');
                continue;
            }
            if (strtolower(pathinfo((string)$name, PATHINFO_EXTENSION)) !== 'xml') {
                flash('danger', $name . ': yalnızca .xml dosyaları kabul edilir.');
                continue;
            }
            try {
                $lastId = EBelgeService::importXml($cid, (string)file_get_contents($files['tmp_name'][$i]), Auth::id());
                $ok++;
            } catch (RuntimeException $e) {
                flash('danger', $name . ': ' . $e->getMessage());
            }
        }
        if ($ok) {
            activity('Gelen e-Fatura içe aktarıldı', "$ok dosya");
            flash('success', "$ok fatura alış faturası olarak içe aktarıldı.");
        }
        if ($ok === 1 && $lastId) {
            redirect('invoices/show', ['id' => $lastId]);
        }
        redirect('ebelge/inbox');
    }

    public function fetch(): void
    {
        require_post();
        $cid = Auth::requireCompany();
        $r = EBelgeService::fetchIncoming($cid, Auth::id());
        activity('Gelen faturalar çekildi', $r['imported'] . ' adet');
        flash($r['imported'] ? 'success' : 'info', $r['imported'] ? $r['imported'] . ' yeni gelen fatura alındı ve alış faturası olarak kaydedildi.' : 'Yeni gelen fatura bulunamadı.');
        foreach ($r['errors'] as $err) {
            flash('warning', $err);
        }
        redirect('ebelge/inbox');
    }

    /** AJAX: VKN/TCKN mükellef sorgusu (cari formu için) */
    public function checkVkn(): void
    {
        Auth::requireCompany();
        $vkn = preg_replace('/\D/', '', (string)input('vkn'));
        if (!Validator::vknOrTckn($vkn)) {
            json_response(['ok' => false, 'message' => 'VKN/TCKN algoritma kontrolünden geçemedi.']);
        }
        $r = EBelgeService::provider(Auth::company())->checkUser($vkn);
        json_response(['ok' => $r->success, 'registered' => $r->status === 'KAYITLI', 'message' => $r->message, 'data' => $r->data]);
    }

    public function logs(): void
    {
        $cid = Auth::requireCompany();
        $total = (int)DB::val('SELECT COUNT(*) FROM ebelge_logs WHERE company_id = ?', [$cid]);
        $pg = paginate($total, 50);
        $rows = DB::all(
            "SELECT l.*, i.number FROM ebelge_logs l LEFT JOIN invoices i ON i.id = l.invoice_id WHERE l.company_id = ? ORDER BY l.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}",
            [$cid]
        );
        view('ebelge/logs', ['title' => 'e-Belge İşlem Günlüğü', 'rows' => $rows, 'pg' => $pg]);
    }
}
