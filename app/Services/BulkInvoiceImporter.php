<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use RuntimeException;

/**
 * Excel (.xlsx) veya CSV dosyasından TOPLU satış faturası oluşturur.
 *
 * Akış:
 *   1) Dosya okunur (xlsx: ZipArchive+SimpleXML, csv: fgetcsv — bağımsız, kütüphane gerektirmez)
 *   2) Başlık satırı eşlenir (Türkçe sütun adları esnek biçimde tanınır)
 *   3) Her satır bir cari + kalem olur; "Grup" sütunu ile aynı faturaya birden çok kalem eklenebilir
 *   4) Cari VKN/TCKN veya ünvandan bulunur; yoksa (opsiyonel) otomatik oluşturulur
 *   5) Faturalar InvoiceService::save ile TASLAK olarak kaydedilir; istenirse onaylanır
 *
 * Mevcut fatura/e-belge mantığına DOKUNMAZ; sadece onu kullanır.
 */
final class BulkInvoiceImporter
{
    /** Kabul edilen sütun başlıkları (normalize edilmiş) -> alan */
    private const SYNONYMS = [
        'group'      => ['grup', 'grupno', 'faturano', 'fatura', 'siparis', 'siparisno', 'belge'],
        'title'      => ['musteri', 'musteriunvani', 'unvan', 'cari', 'cariadi', 'musteriadi', 'adsoyad', 'firma', 'firmaadi', 'aliciunvani'],
        'vkn'        => ['vkn', 'tckn', 'vkntckn', 'vergino', 'vknveyatckn', 'vknvetckn'],
        'tax_office' => ['vergidairesi', 'vd'],
        'email'      => ['eposta', 'email', 'mail', 'epostaadresi'],
        'phone'      => ['telefon', 'tel', 'gsm', 'cep'],
        'city'       => ['il', 'sehir', 'city'],
        'address'    => ['adres'],
        'item'       => ['urun', 'hizmet', 'urunhizmet', 'urunadi', 'hizmetadi', 'kalem', 'mal', 'urunaciklamasi', 'urunhizmetadi'],
        'qty'        => ['miktar', 'adet', 'qty', 'miktaradet'],
        'unit'       => ['birim', 'birimkodu', 'olcu', 'olcubirimi'],
        'price'      => ['birimfiyat', 'fiyat', 'birimfiyati', 'price', 'kdvharicfiyat', 'kdvharicbirimfiyat'],
        'vat'        => ['kdv', 'kdvorani', 'kdvyuzde', 'kdvp', 'vat'],
        'disc'       => ['iskonto', 'indirim', 'iskontoorani', 'iskontop'],
        'date'       => ['faturatarihi', 'tarih', 'date'],
        'note'       => ['aciklama', 'not', 'note', 'faturanotu'],
    ];

    /** Türkçe birim adı -> UBL birim kodu */
    private const UNIT_MAP = [
        'adet' => 'C62', 'ad' => 'C62', 'piece' => 'C62',
        'kg' => 'KGM', 'kilogram' => 'KGM',
        'gr' => 'GRM', 'gram' => 'GRM',
        'lt' => 'LTR', 'litre' => 'LTR',
        'm' => 'MTR', 'metre' => 'MTR',
        'm2' => 'MTK', 'metrekare' => 'MTK',
        'm3' => 'MTQ', 'metrekup' => 'MTQ',
        'saat' => 'HUR', 'sa' => 'HUR',
        'gun' => 'DAY', 'ay' => 'MON', 'yil' => 'ANN',
        'kutu' => 'BX', 'paket' => 'PA', 'set' => 'SET', 'kwh' => 'KWH',
    ];

    private const MAX_ROWS = 5000;

    /** Şablon için sütun başlıkları (gösterilen hali) */
    public const TEMPLATE_HEADERS = [
        'Grup', 'Müşteri Ünvanı', 'VKN/TCKN', 'Vergi Dairesi', 'E-posta', 'İl',
        'Ürün/Hizmet', 'Miktar', 'Birim', 'Birim Fiyat (KDV hariç)', 'KDV %', 'İskonto %', 'Fatura Tarihi', 'Açıklama',
    ];

    public const TEMPLATE_SAMPLES = [
        ['', 'Boğaziçi Yazılım A.Ş.', '4182285148', 'Beşiktaş', 'muhasebe@bogazici.example', 'İstanbul', 'Web tasarım hizmeti', '1', 'Adet', '15000', '20', '0', '', 'WhatsApp sipariş #1024'],
        ['', 'Ahmet Kaya', '12345678901', '', 'ahmet@example.com', 'Bursa', 'Danışmanlık', '3', 'Saat', '750', '20', '10', '', ''],
        ['SIP-7781', 'Delta Donanım A.Ş.', '5269752322', 'Konya', '', 'Konya', 'Klavye', '10', 'Adet', '250', '20', '0', '', 'Toplu sipariş'],
        ['SIP-7781', 'Delta Donanım A.Ş.', '5269752322', 'Konya', '', 'Konya', 'Mouse', '10', 'Adet', '180', '20', '0', '', 'Aynı faturaya 2. kalem'],
    ];

    // ---------------------------------------------------------------------
    // Dosya okuma
    // ---------------------------------------------------------------------

    /**
     * Yüklenen dosyayı ham satır dizisine çevirir (ilk satır başlık dahil).
     * @return array<int, array<int, string>>
     */
    public static function readFile(string $path, string $originalName): array
    {
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($ext === 'xlsx') {
            return self::readXlsx($path);
        }
        if (in_array($ext, ['csv', 'txt', ''], true)) {
            return self::readCsv($path);
        }
        if ($ext === 'xls') {
            throw new RuntimeException('Eski .xls biçimi desteklenmiyor. Lütfen Excel\'de "Farklı Kaydet → .xlsx" veya "CSV (noktalı virgül)" seçin.');
        }
        throw new RuntimeException('Desteklenmeyen dosya türü (.' . $ext . '). .xlsx veya .csv yükleyin.');
    }

    /** @return array<int, array<int, string>> */
    private static function readCsv(string $path): array
    {
        $content = (string)file_get_contents($path);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content); // UTF-8 BOM
        // Türkçe Windows dosyaları çoğu zaman ISO-8859-9 olabilir; UTF-8 değilse çevir
        if (!mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'ISO-8859-9,Windows-1254,UTF-8');
        }
        $firstLine = strtok($content, "\r\n") ?: '';
        $delim = substr_count($firstLine, ';') >= substr_count($firstLine, ',') ? ';' : ',';

        $rows = [];
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $content);
        rewind($fh);
        while (($data = fgetcsv($fh, 0, $delim)) !== false) {
            if ($data === [null] || (count($data) === 1 && trim((string)$data[0]) === '')) {
                continue; // boş satır
            }
            $rows[] = array_map(fn($v) => trim((string)$v), $data);
            if (count($rows) > self::MAX_ROWS + 1) {
                break;
            }
        }
        fclose($fh);
        return $rows;
    }

    /** @return array<int, array<int, string>> */
    private static function readXlsx(string $path): array
    {
        if (!class_exists('ZipArchive')) {
            throw new RuntimeException('Sunucuda ZipArchive eklentisi yok; lütfen CSV olarak yükleyin.');
        }
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Excel dosyası açılamadı (bozuk olabilir).');
        }

        // Paylaşılan metinler
        $shared = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml !== false) {
            $xml = @simplexml_load_string($ssXml);
            if ($xml !== false) {
                foreach ($xml->si as $si) {
                    $t = '';
                    if (isset($si->t)) {
                        $t = (string)$si->t;
                    } else {
                        foreach ($si->r as $r) {
                            $t .= (string)$r->t;
                        }
                    }
                    $shared[] = $t;
                }
            }
        }

        // İlk çalışma sayfası (workbook ilk sheet referansı genelde sheet1.xml)
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheetXml === false) {
            // İlk bulunan worksheet'i al
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if ($name && str_starts_with($name, 'xl/worksheets/') && str_ends_with($name, '.xml')) {
                    $sheetXml = $zip->getFromName($name);
                    break;
                }
            }
        }
        $zip->close();
        if ($sheetXml === false) {
            throw new RuntimeException('Excel içinde çalışma sayfası bulunamadı.');
        }
        $xml = @simplexml_load_string($sheetXml);
        if ($xml === false) {
            throw new RuntimeException('Excel çalışma sayfası okunamadı.');
        }

        $rows = [];
        foreach ($xml->sheetData->row as $row) {
            $cells = [];
            $maxIdx = -1;
            foreach ($row->c as $c) {
                $ref = (string)$c['r'];
                $colLetters = preg_replace('/[0-9]+/', '', $ref) ?: 'A';
                $idx = self::colIndex($colLetters);
                $type = (string)$c['t'];
                if ($type === 's') {
                    $v = $shared[(int)$c->v] ?? '';
                } elseif ($type === 'inlineStr') {
                    $v = (string)$c->is->t;
                } else {
                    $v = (string)$c->v;
                }
                $cells[$idx] = trim((string)$v);
                $maxIdx = max($maxIdx, $idx);
            }
            if ($maxIdx < 0) {
                continue;
            }
            $dense = [];
            for ($i = 0; $i <= $maxIdx; $i++) {
                $dense[$i] = $cells[$i] ?? '';
            }
            if (trim(implode('', $dense)) === '') {
                continue;
            }
            $rows[] = $dense;
            if (count($rows) > self::MAX_ROWS + 1) {
                break;
            }
        }
        return $rows;
    }

    private static function colIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $n = 0;
        for ($i = 0, $len = strlen($letters); $i < $len; $i++) {
            $n = $n * 26 + (ord($letters[$i]) - 64);
        }
        return $n - 1;
    }

    // ---------------------------------------------------------------------
    // Başlık eşleme & normalize
    // ---------------------------------------------------------------------

    private static function norm(string $s): string
    {
        $s = mb_strtolower(trim($s), 'UTF-8');
        $tr = ['ı' => 'i', 'İ' => 'i', 'ş' => 's', 'ğ' => 'g', 'ü' => 'u', 'ö' => 'o', 'ç' => 'c', 'â' => 'a', 'î' => 'i', 'û' => 'u'];
        $s = strtr($s, $tr);
        return preg_replace('/[^a-z0-9]/', '', $s) ?? '';
    }

    /**
     * Başlık satırından alan -> sütun indeksi haritası çıkarır.
     * @param array<int,string> $header
     * @return array<string,int>
     */
    private static function mapHeader(array $header): array
    {
        $map = [];
        foreach ($header as $idx => $label) {
            $n = self::norm((string)$label);
            if ($n === '') {
                continue;
            }
            foreach (self::SYNONYMS as $field => $alts) {
                if (isset($map[$field])) {
                    continue;
                }
                if (in_array($n, $alts, true)) {
                    $map[$field] = $idx;
                    break;
                }
            }
        }
        return $map;
    }

    // ---------------------------------------------------------------------
    // İçe aktarma
    // ---------------------------------------------------------------------

    /**
     * @param array<int,array<int,string>> $rawRows  readFile() çıktısı (başlık dahil)
     * @return array{ok:bool, invoices:int, contacts_created:int, lines:int, errors:array<int,string>, warnings:array<int,string>}
     */
    public static function import(
        int $companyId,
        int $userId,
        array $company,
        array $rawRows,
        bool $autoCreateContacts = true,
        bool $approve = false
    ): array {
        if (count($rawRows) < 2) {
            throw new RuntimeException('Dosyada başlık satırı ve en az bir veri satırı olmalıdır.');
        }
        $header = array_shift($rawRows);
        $map = self::mapHeader($header);

        foreach (['title', 'item', 'qty', 'price'] as $req) {
            if (!isset($map[$req])) {
                $names = ['title' => 'Müşteri Ünvanı', 'item' => 'Ürün/Hizmet', 'qty' => 'Miktar', 'price' => 'Birim Fiyat'];
                throw new RuntimeException('Zorunlu sütun bulunamadı: "' . $names[$req] . '". Lütfen şablonu kullanın.');
            }
        }

        $companyIsEfatura = (int)($company['is_efatura_user'] ?? 0) === 1;
        $errors = [];
        $warnings = [];
        $contactsCreated = 0;
        $groups = []; // key => ['header'=>..., 'lines'=>[], 'contact_id'=>int]
        $contactCache = []; // cacheKey => contact row

        $get = function (array $row, string $field) use ($map): string {
            return isset($map[$field]) ? trim((string)($row[$map[$field]] ?? '')) : '';
        };

        foreach ($rawRows as $i => $row) {
            $lineNo = $i + 2; // 1 = başlık
            $title = $get($row, 'title');
            $item = $get($row, 'item');
            $qtyRaw = $get($row, 'qty');
            $priceRaw = $get($row, 'price');

            if ($title === '' && $item === '' && $qtyRaw === '' && $priceRaw === '') {
                continue; // tamamen boş satır
            }
            if ($title === '') {
                $errors[] = "Satır $lineNo: Müşteri ünvanı boş.";
                continue;
            }
            if ($item === '') {
                $errors[] = "Satır $lineNo: Ürün/Hizmet adı boş.";
                continue;
            }
            $qty = parse_num($qtyRaw);
            if ($qty <= 0) {
                $errors[] = "Satır $lineNo: Miktar geçersiz (" . $qtyRaw . ').';
                continue;
            }
            $price = parse_num($priceRaw);
            if ($price < 0) {
                $errors[] = "Satır $lineNo: Birim fiyat geçersiz.";
                continue;
            }

            // Cari çöz
            try {
                $resolved = self::resolveContact($companyId, $get($row, 'title'), $get($row, 'vkn'), [
                    'tax_office' => $get($row, 'tax_office'),
                    'email'      => $get($row, 'email'),
                    'phone'      => $get($row, 'phone'),
                    'city'       => $get($row, 'city'),
                    'address'    => $get($row, 'address'),
                ], $autoCreateContacts, $contactCache, $warnings, $lineNo);
            } catch (RuntimeException $e) {
                $errors[] = "Satır $lineNo: " . $e->getMessage();
                continue;
            }
            $contact = $resolved['contact'];
            if ($resolved['created']) {
                $contactsCreated++;
            }

            $vatRaw = $get($row, 'vat');
            if ($vatRaw === '') {
                $vat = 20;
            } else {
                $vat = (int)round(parse_num($vatRaw));
                if (!in_array($vat, Codes::VAT_RATES, true)) {
                    $warnings[] = "Satır $lineNo: KDV %$vat geçersiz, %20 varsayıldı.";
                    $vat = 20;
                }
            }
            $disc = max(0.0, min(100.0, parse_num($get($row, 'disc'))));
            $unit = self::unitCode($get($row, 'unit'));

            // Fatura grup anahtarı: Grup sütunu doluysa aynı cari+grup birleşir, değilse her satır ayrı fatura
            $groupVal = $get($row, 'group');
            $gKey = $contact['id'] . '|' . ($groupVal !== '' ? 'G:' . $groupVal : 'R:' . $lineNo);

            if (!isset($groups[$gKey])) {
                $docType = ((int)$contact['is_efatura_user'] === 1)
                    ? 'EFATURA'
                    : ($companyIsEfatura ? 'EARSIV' : 'KAGIT');
                $groups[$gKey] = [
                    'contact_id' => (int)$contact['id'],
                    'doc_type'   => $docType,
                    'date'       => self::parseDate($get($row, 'date')),
                    'note'       => mb_substr($get($row, 'note'), 0, 2000),
                    'lines'      => [],
                ];
            }
            $groups[$gKey]['lines'][] = [
                'name'          => mb_substr($item, 0, 300),
                'quantity'      => $qty,
                'unit_code'     => $unit,
                'unit_price'    => $price,
                'discount_rate' => $disc,
                'vat_rate'      => $vat,
            ];
        }

        if (!$groups) {
            return ['ok' => false, 'invoices' => 0, 'contacts_created' => $contactsCreated, 'lines' => 0, 'errors' => $errors ?: ['İçe aktarılacak geçerli satır bulunamadı.'], 'warnings' => $warnings];
        }

        $invoiceCount = 0;
        $lineCount = 0;
        foreach ($groups as $gKey => $g) {
            $header = [
                'contact_id'   => $g['contact_id'],
                'direction'    => 'satis',
                'doc_type'     => $g['doc_type'],
                'profile'      => $g['doc_type'] === 'EFATURA' ? 'TEMELFATURA' : 'EARSIVFATURA',
                'invoice_type' => 'SATIS',
                'issue_date'   => $g['date'],
                'issue_time'   => date('H:i:s'),
                'due_date'     => date('Y-m-d', strtotime($g['date'] . ' +30 days')),
                'currency'     => 'TRY',
                'notes'        => $g['note'],
                'number'       => '',
                'source'       => 'TOPLU_ICE_AKTARIM',
            ];
            try {
                $invId = InvoiceService::save($companyId, $header, $g['lines'], null, $userId);
                $invoiceCount++;
                $lineCount += count($g['lines']);
                if ($approve) {
                    InvoiceService::approve($companyId, $invId);
                }
            } catch (RuntimeException $e) {
                $errors[] = 'Fatura oluşturulamadı (cari #' . $g['contact_id'] . '): ' . $e->getMessage();
            }
        }

        activity('Toplu fatura içe aktarıldı', $invoiceCount . ' fatura / ' . $lineCount . ' kalem');

        return [
            'ok'               => $invoiceCount > 0,
            'invoices'         => $invoiceCount,
            'contacts_created' => $contactsCreated,
            'lines'            => $lineCount,
            'errors'           => $errors,
            'warnings'         => $warnings,
        ];
    }

    /**
     * VKN/TCKN veya ünvandan cari bulur; yoksa (izinliyse) oluşturur.
     * @return array{contact:array, created:bool}
     */
    private static function resolveContact(
        int $companyId,
        string $title,
        string $vknRaw,
        array $extra,
        bool $autoCreate,
        array &$cache,
        array &$warnings,
        int $lineNo
    ): array {
        $vkn = preg_replace('/\D/', '', $vknRaw) ?: '';
        $cacheKey = $vkn !== '' ? 'v:' . $vkn : 't:' . mb_strtolower($title, 'UTF-8');
        if (isset($cache[$cacheKey])) {
            return ['contact' => $cache[$cacheKey], 'created' => false];
        }

        $contact = null;
        if ($vkn !== '') {
            $contact = DB::one('SELECT * FROM contacts WHERE company_id = ? AND vkn_tckn = ?', [$companyId, $vkn]);
        }
        if (!$contact) {
            $contact = DB::one('SELECT * FROM contacts WHERE company_id = ? AND LOWER(title) = LOWER(?)', [$companyId, $title]);
        }

        $created = false;
        if (!$contact) {
            if (!$autoCreate) {
                throw new RuntimeException('Cari bulunamadı: "' . $title . '" (otomatik cari oluşturma kapalı).');
            }
            $validVkn = $vkn !== '' && Validator::vknOrTckn($vkn);
            if ($vkn !== '' && !$validVkn) {
                $warnings[] = "Satır $lineNo: VKN/TCKN ($vkn) geçersiz, cari numarasız oluşturuldu.";
            }
            $isPerson = $validVkn && strlen($vkn) === 11 ? 1 : 0;
            $data = [
                'company_id'      => $companyId,
                'type'            => 'musteri',
                'title'           => mb_substr($title, 0, 250),
                'is_person'       => $isPerson,
                'vkn_tckn'        => $validVkn ? $vkn : null,
                'tax_office'      => mb_substr($extra['tax_office'] ?? '', 0, 120) ?: null,
                'address'         => mb_substr($extra['address'] ?? '', 0, 500) ?: null,
                'city'            => mb_substr($extra['city'] ?? '', 0, 100) ?: null,
                'country'         => 'Türkiye',
                'phone'           => mb_substr($extra['phone'] ?? '', 0, 50) ?: null,
                'email'           => (Validator::email($extra['email'] ?? '') ? ($extra['email'] ?: null) : null),
                'is_efatura_user' => 0,
                'created_at'      => now(),
            ];
            $id = DB::insert('contacts', $data);
            $contact = DB::one('SELECT * FROM contacts WHERE id = ?', [$id]);
            $created = true;
        }

        $cache[$cacheKey] = $contact;
        return ['contact' => $contact, 'created' => $created];
    }

    private static function unitCode(string $raw): string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return 'C62';
        }
        if (isset(Codes::UNITS[strtoupper($raw)])) {
            return strtoupper($raw); // zaten kod girilmiş (C62, KGM...)
        }
        $n = self::norm($raw);
        return self::UNIT_MAP[$n] ?? 'C62';
    }

    private static function parseDate(string $raw): string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return today();
        }
        // dd.mm.yyyy veya dd/mm/yyyy
        if (preg_match('#^(\d{1,2})[./-](\d{1,2})[./-](\d{4})$#', $raw, $m)) {
            $d = sprintf('%04d-%02d-%02d', (int)$m[3], (int)$m[2], (int)$m[1]);
            return self::validDate($d) ? $d : today();
        }
        // yyyy-mm-dd
        if (preg_match('#^(\d{4})[./-](\d{1,2})[./-](\d{1,2})$#', $raw, $m)) {
            $d = sprintf('%04d-%02d-%02d', (int)$m[1], (int)$m[2], (int)$m[3]);
            return self::validDate($d) ? $d : today();
        }
        // Excel seri tarih sayısı (ör. 45992)
        if (preg_match('/^\d{5}$/', $raw)) {
            $ts = ((int)$raw - 25569) * 86400;
            return gmdate('Y-m-d', $ts);
        }
        return today();
    }

    private static function validDate(string $ymd): bool
    {
        [$y, $m, $d] = array_map('intval', explode('-', $ymd));
        return checkdate($m, $d, $y);
    }
}
