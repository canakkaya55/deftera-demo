<?php
declare(strict_types=1);

namespace App\Services\EBelge;

use App\Core\DB;
use App\Services\Codes;
use App\Services\InvoiceService;
use App\Services\Validator;
use RuntimeException;

/**
 * e-Fatura / e-Arşiv iş akışlarının merkezi.
 */
final class EBelgeService
{
    public const PROVIDERS = [
        'demo'   => 'Demo Entegratör (Test)',
        'dogan'  => 'Doğan e-Portal',
        'custom' => 'Özel Entegratör (API şablonu)',
    ];

    public static function provider(array $company): ProviderInterface
    {
        $company['ebelge_password'] = \App\Core\Crypto::decrypt($company['ebelge_password'] ?? '');
        return match ($company['ebelge_provider'] ?? 'demo') {
            'dogan'  => new DoganEPortalProvider($company),
            'custom' => new IntegratorTemplateProvider($company),
            default => new DemoProvider($company),
        };
    }

    private static function load(int $companyId, int $invoiceId): array
    {
        $inv = DB::one('SELECT * FROM invoices WHERE id = ? AND company_id = ?', [$invoiceId, $companyId]);
        if (!$inv) {
            throw new RuntimeException('Fatura bulunamadı.');
        }
        $company = DB::one('SELECT * FROM companies WHERE id = ?', [$companyId]);
        $contact = DB::one('SELECT * FROM contacts WHERE id = ?', [$inv['contact_id']]);
        $lines = DB::all(
            'SELECT l.*, p.code AS product_code FROM invoice_lines l LEFT JOIN products p ON p.id = l.product_id WHERE l.invoice_id = ? ORDER BY l.sort, l.id',
            [$invoiceId]
        );
        return [$inv, $company, $contact, $lines];
    }

    /** Gönderim öncesi kontroller (GİB şematron kurallarının temel kısmı) */
    public static function validate(array $inv, array $company, array $contact, array $lines): array
    {
        $err = [];
        if ($inv['direction'] !== 'satis') {
            $err[] = 'Yalnızca satış faturaları e-Belge olarak gönderilebilir.';
        }
        if (!in_array($inv['doc_type'], ['EFATURA', 'EARSIV'], true)) {
            $err[] = 'Belge türü kağıt fatura; e-Belge olarak gönderilemez.';
        }
        if ($inv['status'] !== 'ONAYLI') {
            $err[] = 'Fatura önce onaylanmalıdır.';
        }
        if (!(int)$company['is_efatura_user']) {
            $err[] = 'Firmanız e-Fatura/e-Arşiv mükellefi olarak işaretlenmemiş (Ayarlar > Firma).';
        }
        if (!Validator::vknOrTckn((string)$company['vkn'])) {
            $err[] = 'Firma VKN/TCKN bilgisi geçersiz.';
        }
        if (!preg_match('/^[A-Z0-9]{3}\d{13}$/', (string)$inv['number'])) {
            $err[] = 'Fatura numarası GİB formatına uygun değil (ABC2026000000001).';
        }
        if (!preg_match('/^[0-9A-F]{8}-[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{12}$/i', (string)$inv['uuid'])) {
            $err[] = 'ETTN (UUID) geçersiz.';
        }
        $cid = (string)$contact['vkn_tckn'];
        if ($inv['doc_type'] === 'EFATURA') {
            if (!Validator::vknOrTckn($cid)) {
                $err[] = 'Alıcının VKN/TCKN bilgisi geçersiz.';
            }
            if (!(int)$contact['is_efatura_user'] || empty($contact['efatura_alias'])) {
                $err[] = 'Alıcı e-Fatura mükellefi değil veya posta kutusu etiketi yok. Cari kartından "Mükellef Sorgula" yapın ya da e-Arşiv seçin.';
            }
        } elseif ($cid !== '' && !Validator::vknOrTckn($cid) && $cid !== '11111111111') {
            $err[] = 'Alıcının VKN/TCKN bilgisi geçersiz.';
        }
        if ($inv['doc_type'] === 'EARSIV' && $inv['profile'] !== 'EARSIVFATURA') {
            $err[] = 'e-Arşiv faturası senaryosu EARSIVFATURA olmalıdır.';
        }
        if (trim((string)$company['address']) === '' || trim((string)$company['city']) === '') {
            $err[] = 'Firma adres / il bilgisi eksik.';
        }
        if (!$lines) {
            $err[] = 'Faturada satır yok.';
        }
        if ($inv['invoice_type'] === 'TEVKIFAT' && !isset(Codes::WITHHOLDING[$inv['withholding_code'] ?? ''])) {
            $err[] = 'Tevkifat kodu geçersiz.';
        }
        if ($inv['invoice_type'] === 'ISTISNA' && !isset(Codes::EXEMPTIONS[$inv['exemption_code'] ?? ''])) {
            $err[] = 'İstisna sebep kodu geçersiz.';
        }
        // Toplam tutarlılık kontrolü
        $sum = array_sum(array_map(fn($l) => (float)$l['line_total'], $lines));
        if (abs($sum - (float)$inv['line_ext_total']) > 0.01) {
            $err[] = 'Satır toplamları fatura toplamı ile uyuşmuyor.';
        }
        return $err;
    }

    public static function xml(int $companyId, int $invoiceId): string
    {
        [$inv, $company, $contact, $lines] = self::load($companyId, $invoiceId);
        $dir = $inv['direction'] === 'satis' ? 'outbox' : 'inbox';
        $file = STORAGE_PATH . '/ebelge/' . $dir . '/' . preg_replace('/[^A-F0-9-]/', '', strtoupper($inv['uuid'])) . '.xml';
        if (is_file($file)) {
            return (string)file_get_contents($file);
        }
        if ($inv['direction'] === 'alis') {
            // Gelen faturanın aslı yoksa kayıttan yeniden üretilir (satıcı = cari)
            $supplier = ['vkn' => $contact['vkn_tckn'], 'title' => $contact['title'], 'tax_office' => $contact['tax_office'],
                'address' => $contact['address'], 'district' => $contact['district'], 'city' => $contact['city'],
                'phone' => $contact['phone'], 'email' => $contact['email'], 'first_name' => $contact['first_name'], 'last_name' => $contact['last_name']];
            $customer = ['vkn_tckn' => $company['vkn'], 'title' => $company['title'], 'tax_office' => $company['tax_office'],
                'address' => $company['address'], 'district' => $company['district'], 'city' => $company['city'], 'country' => 'Türkiye', 'is_person' => 0];
            $inv['number'] = $inv['number'] ?: 'TASLAK';
            return (new UblBuilder())->build($inv, $lines, $supplier, $customer);
        }
        $inv['number'] = $inv['number'] ?: 'TASLAK';
        return (new UblBuilder())->build($inv, $lines, $company, $contact);
    }

    public static function send(int $companyId, int $invoiceId): array
    {
        [$inv, $company, $contact, $lines] = self::load($companyId, $invoiceId);
        if (in_array($inv['ebelge_status'], ['GONDERILDI', 'BASARILI', 'KABUL'], true)) {
            throw new RuntimeException('Bu fatura zaten gönderilmiş.');
        }
        $errors = self::validate($inv, $company, $contact, $lines);
        if ($errors) {
            self::log($companyId, $invoiceId, 'Doğrulama', 'HATA', implode(' | ', $errors));
            return ['ok' => false, 'message' => implode("\n", $errors)];
        }
        $xml = (new UblBuilder())->build($inv, $lines, $company, $contact);
        $file = STORAGE_PATH . '/ebelge/outbox/' . strtoupper($inv['uuid']) . '.xml';
        file_put_contents($file, $xml);

        $provider = self::provider($company);
        $res = $inv['doc_type'] === 'EFATURA'
            ? $provider->sendEInvoice($xml, $inv, (string)$contact['efatura_alias'])
            : $provider->sendEArchive($xml, $inv);

        DB::update('invoices', [
            'ebelge_status'   => $res->status ?? ($res->success ? 'GONDERILDI' : 'HATA'),
            'ebelge_envelope' => $res->data['envelope'] ?? $inv['ebelge_envelope'],
            'ebelge_message'  => mb_substr($res->message, 0, 500),
            'ebelge_sent_at'  => $res->success ? now() : $inv['ebelge_sent_at'],
            'updated_at'      => now(),
        ], 'id = ?', [$invoiceId]);
        self::log($companyId, $invoiceId, 'Gönderim', $res->status, $res->message);
        return ['ok' => $res->success, 'message' => $res->message];
    }

    public static function query(int $companyId, int $invoiceId): array
    {
        [$inv, $company] = self::load($companyId, $invoiceId);
        if (!in_array($inv['ebelge_status'], ['GONDERILDI', 'BASARILI', 'KABUL', 'RED'], true)) {
            throw new RuntimeException('Bu fatura için sorgulanacak gönderim yok.');
        }
        $res = self::provider($company)->queryStatus($inv);
        if ($res->success && $res->status) {
            DB::update('invoices', ['ebelge_status' => $res->status, 'ebelge_message' => mb_substr($res->message, 0, 500), 'updated_at' => now()], 'id = ?', [$invoiceId]);
        }
        self::log($companyId, $invoiceId, 'Durum Sorgu', $res->status, $res->message);
        return ['ok' => $res->success, 'message' => $res->message, 'status' => $res->status];
    }

    public static function cancelArchive(int $companyId, int $invoiceId): array
    {
        [$inv, $company] = self::load($companyId, $invoiceId);
        if ($inv['doc_type'] !== 'EARSIV' || $inv['ebelge_status'] !== 'BASARILI') {
            throw new RuntimeException('Yalnızca başarıyla raporlanmış e-Arşiv faturaları iptal edilebilir.');
        }
        $res = self::provider($company)->cancelEArchive($inv);
        if ($res->success) {
            DB::tx(function () use ($companyId, $invoiceId, $res) {
                InvoiceService::applyStock($invoiceId, -1);
                DB::update('invoices', ['status' => 'IPTAL', 'ebelge_status' => 'IPTAL', 'ebelge_message' => $res->message, 'updated_at' => now()], 'id = ? AND company_id = ?', [$invoiceId, $companyId]);
            });
        }
        self::log($companyId, $invoiceId, 'e-Arşiv İptal', $res->status, $res->message);
        return ['ok' => $res->success, 'message' => $res->message];
    }

    /** Cari için GİB mükellef sorgusu; cari kartını günceller */
    public static function checkContact(int $companyId, int $contactId): array
    {
        $contact = DB::one('SELECT * FROM contacts WHERE id = ? AND company_id = ?', [$contactId, $companyId]);
        if (!$contact) {
            throw new RuntimeException('Cari bulunamadı.');
        }
        if (!Validator::vknOrTckn((string)$contact['vkn_tckn'])) {
            throw new RuntimeException('Cari VKN/TCKN geçersiz, sorgu yapılamaz.');
        }
        $company = DB::one('SELECT * FROM companies WHERE id = ?', [$companyId]);
        $res = self::provider($company)->checkUser((string)$contact['vkn_tckn']);
        if ($res->success) {
            $registered = $res->status === 'KAYITLI';
            DB::update('contacts', [
                'is_efatura_user' => $registered ? 1 : 0,
                'efatura_alias' => $registered ? ($res->data['alias'] ?? null) : null,
            ], 'id = ?', [$contactId]);
        }
        return ['ok' => $res->success, 'registered' => $res->status === 'KAYITLI', 'message' => $res->message, 'data' => $res->data];
    }

    /** Gelen e-Fatura XML'ini alış faturası olarak içe aktarır */
    public static function importXml(int $companyId, string $xml, ?int $userId = null): int
    {
        $p = (new UblParser())->parse($xml);
        $company = DB::one('SELECT * FROM companies WHERE id = ?', [$companyId]);

        if (!empty($p['customer']['vkn_tckn']) && $p['customer']['vkn_tckn'] !== $company['vkn']) {
            throw new RuntimeException('Bu fatura firmanıza (' . $company['vkn'] . ') değil, ' . $p['customer']['vkn_tckn'] . ' VKN/TCKN\'li alıcıya düzenlenmiş.');
        }
        if ($p['uuid'] && DB::val('SELECT id FROM invoices WHERE company_id = ? AND uuid = ?', [$companyId, $p['uuid']])) {
            throw new RuntimeException('Bu fatura (ETTN: ' . $p['uuid'] . ') daha önce içe aktarılmış.');
        }
        $sup = $p['supplier'];
        if (empty($sup['vkn_tckn'])) {
            throw new RuntimeException('Satıcı VKN/TCKN bilgisi okunamadı.');
        }

        return DB::tx(function () use ($companyId, $p, $sup, $xml, $userId) {
            $contactId = (int)DB::val('SELECT id FROM contacts WHERE company_id = ? AND vkn_tckn = ?', [$companyId, $sup['vkn_tckn']]);
            if (!$contactId) {
                $gib = DB::one('SELECT alias FROM gib_users WHERE vkn = ?', [$sup['vkn_tckn']]);
                $contactId = DB::insert('contacts', [
                    'company_id' => $companyId, 'type' => 'tedarikci', 'title' => mb_substr($sup['title'] ?: 'Tedarikçi', 0, 250),
                    'is_person' => $sup['is_person'], 'first_name' => $sup['first_name'] ?: null, 'last_name' => $sup['last_name'] ?: null,
                    'vkn_tckn' => $sup['vkn_tckn'], 'tax_office' => $sup['tax_office'] ?: null, 'address' => $sup['address'] ?: null,
                    'district' => $sup['district'] ?: null, 'city' => $sup['city'] ?: null, 'phone' => $sup['phone'] ?: null,
                    'email' => $sup['email'] ?: null, 'is_efatura_user' => $p['profile'] === 'EARSIVFATURA' ? 0 : 1,
                    'efatura_alias' => $gib['alias'] ?? null, 'created_at' => now(),
                ]);
            }
            // Ürün eşleştirme (aynı isimli ürün kartı varsa stok güncellenir)
            $lines = [];
            foreach ($p['lines'] as $l) {
                $l['product_id'] = DB::val('SELECT id FROM products WHERE company_id = ? AND LOWER(name) = LOWER(?)', [$companyId, $l['name']]);
                $l['vat_rate'] = in_array((int)$l['vat_rate'], Codes::VAT_RATES, true) ? $l['vat_rate'] : 20;
                $lines[] = $l;
            }
            $type = isset(Codes::INVOICE_TYPES[$p['invoice_type']]) ? $p['invoice_type'] : 'SATIS';
            if ($type === 'TEVKIFAT' && !isset(Codes::WITHHOLDING[$p['withholding_code']])) {
                $type = 'SATIS';
            }
            if ($type === 'ISTISNA' && !isset(Codes::EXEMPTIONS[$p['exemption_code']])) {
                $p['exemption_code'] = '350';
            }
            $id = InvoiceService::save($companyId, [
                'contact_id' => $contactId, 'direction' => 'alis',
                'doc_type' => $p['profile'] === 'EARSIVFATURA' ? 'EARSIV' : 'EFATURA',
                'profile' => $p['profile'], 'invoice_type' => $type, 'number' => $p['number'], 'uuid' => $p['uuid'] ?: uuid_v4(),
                'issue_date' => $p['issue_date'], 'issue_time' => $p['issue_time'], 'due_date' => $p['due_date'],
                'currency' => $p['currency'], 'notes' => $p['notes'], 'withholding_code' => $p['withholding_code'],
                'exemption_code' => $p['exemption_code'], 'source' => 'GELEN_EFATURA', 'ebelge_status' => 'GELEN',
            ], $lines, null, $userId);

            $uuid = (string)DB::val('SELECT uuid FROM invoices WHERE id = ?', [$id]);
            file_put_contents(STORAGE_PATH . '/ebelge/inbox/' . strtoupper($uuid) . '.xml', $xml);
            self::log($companyId, $id, 'Gelen Fatura', 'GELEN', 'Fatura ' . $p['number'] . ' içe aktarıldı.');
            return $id;
        });
    }

    /** Entegratörden gelen faturaları çeker ve içe aktarır */
    public static function fetchIncoming(int $companyId, ?int $userId = null): array
    {
        $company = DB::one('SELECT * FROM companies WHERE id = ?', [$companyId]);
        $imported = 0;
        $errors = [];
        foreach (self::provider($company)->fetchIncoming() as $xml) {
            try {
                self::importXml($companyId, $xml, $userId);
                $imported++;
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
            }
        }
        return ['imported' => $imported, 'errors' => $errors];
    }

    public static function log(int $companyId, ?int $invoiceId, string $action, ?string $status, string $message): void
    {
        DB::insert('ebelge_logs', [
            'company_id' => $companyId, 'invoice_id' => $invoiceId, 'action' => $action,
            'status' => $status, 'message' => mb_substr($message, 0, 1000), 'created_at' => now(),
        ]);
    }
}
