<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/**
 * Demo verileri: 3 firma (mükellef), cariler, ürünler, 6 aylık fatura/tahsilat/gider hareketleri.
 * Tüm firma ve kişi isimleri kurgusaldır. VKN/TCKN'ler algoritmaya uygun rastgele üretilir.
 */
final class DemoSeeder
{
    public const DEMO_PASSWORD = 'Demo1234!';

    public static function run(): void
    {
        mt_srand(20261203);
        DB::tx(function () {
            $now = now();
            $admin = DB::insert('users', ['name' => 'Demo Mali Müşavir', 'email' => 'admin@deftera.com', 'password_hash' => password_hash(self::DEMO_PASSWORD, PASSWORD_DEFAULT), 'role' => 'admin', 'is_active' => 1, 'created_at' => $now]);
            $user = DB::insert('users', ['name' => 'Demo Muhasebe Personeli', 'email' => 'kullanici@deftera.com', 'password_hash' => password_hash(self::DEMO_PASSWORD, PASSWORD_DEFAULT), 'role' => 'user', 'is_active' => 1, 'created_at' => $now]);

            $companies = [
                ['Anadolu Bilişim Teknolojileri A.Ş.', 'Kozyatağı', 'Kadıköy', 'İstanbul', 'ABF', 'ABA', 1, 'tech'],
                ['Ege Gıda Sanayi ve Ticaret Ltd. Şti.', 'Kemalpaşa OSB', 'Kemalpaşa', 'İzmir', 'EGF', 'EGA', 1, 'food'],
                ['Yıldız Kırtasiye - Selin Yıldız', 'Kızılay', 'Çankaya', 'Ankara', 'YKF', 'YKA', 0, 'stationery'],
            ];
            foreach ($companies as $i => [$title, $vd, $district, $city, $efp, $eap, $isE, $kind]) {
                $vkn = $kind === 'stationery' ? self::tckn() : self::vkn();
                $cid = DB::insert('companies', [
                    'title' => $title, 'vkn' => $vkn, 'tax_office' => $vd, 'address' => 'Atatürk Cad. No:' . (10 + $i * 7) . ' Kat:' . ($i + 2),
                    'district' => $district, 'city' => $city, 'phone' => '0' . (212 + $i * 20) . ' 555 ' . (10 + $i) . ' ' . (20 + $i),
                    'email' => 'info@' . ['anadolubilisim', 'egegida', 'yildizkirtasiye'][$i] . '.test',
                    'website' => 'www.' . ['anadolubilisim', 'egegida', 'yildizkirtasiye'][$i] . '.test',
                    'iban' => 'TR' . str_pad((string)mt_rand(10, 99), 2, '0') . '0006' . str_pad((string)mt_rand(1, 999999999), 18, '0', STR_PAD_LEFT),
                    'mersis_no' => $kind === 'stationery' ? null : '0' . substr($vkn, 0, 10) . '00015',
                    'efatura_prefix' => $efp, 'earsiv_prefix' => $eap, 'paper_prefix' => 'KGT',
                    'is_efatura_user' => $isE, 'efatura_alias' => $isE ? 'urn:mail:defaultpk@' . ['anadolubilisim', 'egegida', 'yildizkirtasiye'][$i] . '.test' : null,
                    'ebelge_provider' => 'demo', 'ebelge_test_mode' => 1, 'created_at' => $now,
                ]);
                if ($isE) {
                    DB::insert('gib_users', ['vkn' => $vkn, 'title' => $title, 'alias' => 'urn:mail:defaultpk@' . ['anadolubilisim', 'egegida', 'yildizkirtasiye'][$i] . '.test', 'registered_at' => '2020-01-01']);
                }
                if ($i < 2) {
                    DB::insert('user_companies', ['user_id' => $user, 'company_id' => $cid]);
                }
                self::seedCompany($cid, $kind, $admin);
            }

            // e-Fatura kayıtlı ek (cari olarak tanımlı olmayan) tedarikçiler - gelen fatura demosu için
            foreach (['Marmara Kağıt ve Ambalaj A.Ş.', 'Trakya Lojistik Hizmetleri Ltd. Şti.', 'Karadeniz Ofis Mobilyaları A.Ş.', 'Akdeniz Temizlik Ürünleri Ltd. Şti.'] as $t) {
                DB::insert('gib_users', ['vkn' => self::vkn(), 'title' => $t, 'alias' => 'urn:mail:defaultpk@' . self::slug($t) . '.test', 'registered_at' => '2021-06-01']);
            }
        });
    }

    private static function seedCompany(int $cid, string $kind, int $userId): void
    {
        $now = now();
        $kasa = DB::insert('accounts', ['company_id' => $cid, 'type' => 'kasa', 'name' => 'Merkez Kasa', 'currency' => 'TRY', 'opening_balance' => 25000, 'is_active' => 1, 'created_at' => $now]);
        $banka = DB::insert('accounts', ['company_id' => $cid, 'type' => 'banka', 'name' => 'Banka Vadesiz TL', 'bank_name' => 'Örnek Bankası', 'iban' => 'TR330006100519786457841326', 'currency' => 'TRY', 'opening_balance' => 1250000, 'is_active' => 1, 'created_at' => $now]);
        DB::insert('accounts', ['company_id' => $cid, 'type' => 'banka', 'name' => 'POS Hesabı', 'bank_name' => 'Örnek Bankası', 'currency' => 'TRY', 'opening_balance' => 0, 'is_active' => 1, 'created_at' => $now]);

        // Cariler
        $cities = [['Kadıköy', 'İstanbul'], ['Çankaya', 'Ankara'], ['Konak', 'İzmir'], ['Nilüfer', 'Bursa'], ['Muratpaşa', 'Antalya'], ['Selçuklu', 'Konya'], ['Seyhan', 'Adana'], ['Tepebaşı', 'Eskişehir']];
        $customerNames = [
            'tech'       => ['Boğaziçi Yazılım A.Ş.', 'Kuzey Enerji Ltd. Şti.', 'Mavi Lojistik A.Ş.', 'Toros İnşaat Taahhüt A.Ş.', 'Pera Danışmanlık Ltd. Şti.', 'Defne Eğitim Kurumları A.Ş.'],
            'food'       => ['Lezzet Market Zinciri A.Ş.', 'Saray Restoran İşletmeleri Ltd. Şti.', 'Doğa Otel Turizm A.Ş.', 'Kardeşler Toptan Gıda Ltd. Şti.', 'Yeşil Vadi Catering A.Ş.', 'Liman Kafe Ltd. Şti.'],
            'stationery' => ['Bilge Koleji A.Ş.', 'Atlas Mimarlık Ltd. Şti.', 'Güneş Hukuk Bürosu', 'Akasya Dershanesi Ltd. Şti.', 'Çınar Sigorta Aracılık A.Ş.'],
        ][$kind];
        $supplierNames = [
            'tech'       => ['Delta Donanım Dağıtım A.Ş.', 'Netkom Telekomünikasyon A.Ş.', 'Plaza Ofis Kiralama Ltd. Şti.'],
            'food'       => ['Ova Tarım Ürünleri Ltd. Şti.', 'Bereket Un Sanayi A.Ş.', 'Kristal Ambalaj Ltd. Şti.'],
            'stationery' => ['Kalem Dünyası Toptan A.Ş.', 'Marmara Kağıt Dağıtım Ltd. Şti.'],
        ][$kind];
        $persons = [['Ahmet', 'Kaya'], ['Elif', 'Demir'], ['Murat', 'Şahin']];

        $contacts = [];
        foreach ($customerNames as $k => $name) {
            $vkn = self::vkn();
            $isE = $k % 3 !== 2; // çoğunluk e-Fatura mükellefi
            $slug = self::slug($name);
            if ($isE) {
                DB::insert('gib_users', ['vkn' => $vkn, 'title' => $name, 'alias' => 'urn:mail:defaultpk@' . $slug . '.test', 'registered_at' => '2019-03-01']);
            }
            [$dist, $city] = $cities[$k % count($cities)];
            $contacts['customer'][] = DB::insert('contacts', [
                'company_id' => $cid, 'type' => 'musteri', 'title' => $name, 'is_person' => 0, 'vkn_tckn' => $vkn,
                'tax_office' => $dist, 'address' => 'Cumhuriyet Mah. ' . ($k + 3) . '. Sok. No:' . ($k * 4 + 1), 'district' => $dist, 'city' => $city,
                'phone' => '05' . mt_rand(30, 59) . ' ' . mt_rand(100, 999) . ' ' . mt_rand(10, 99) . ' ' . mt_rand(10, 99),
                'email' => 'muhasebe@' . $slug . '.test', 'is_efatura_user' => $isE ? 1 : 0,
                'efatura_alias' => $isE ? 'urn:mail:defaultpk@' . $slug . '.test' : null, 'created_at' => $now,
            ]);
        }
        foreach ($persons as $k => [$fn, $ln]) {
            [$dist, $city] = $cities[($k + 3) % count($cities)];
            $contacts['customer'][] = DB::insert('contacts', [
                'company_id' => $cid, 'type' => 'musteri', 'title' => "$fn $ln", 'is_person' => 1, 'first_name' => $fn, 'last_name' => $ln,
                'vkn_tckn' => self::tckn(), 'address' => 'Bahçelievler Mah. No:' . ($k + 7), 'district' => $dist, 'city' => $city,
                'phone' => '0532 ' . mt_rand(100, 999) . ' ' . mt_rand(10, 99) . ' ' . mt_rand(10, 99), 'email' => mb_strtolower(self::slug($fn . $ln)) . '@eposta.test',
                'is_efatura_user' => 0, 'created_at' => $now,
            ]);
        }
        foreach ($supplierNames as $k => $name) {
            $vkn = self::vkn();
            $slug = self::slug($name);
            DB::insert('gib_users', ['vkn' => $vkn, 'title' => $name, 'alias' => 'urn:mail:defaultpk@' . $slug . '.test', 'registered_at' => '2018-01-01']);
            [$dist, $city] = $cities[($k + 5) % count($cities)];
            $contacts['supplier'][] = DB::insert('contacts', [
                'company_id' => $cid, 'type' => 'tedarikci', 'title' => $name, 'is_person' => 0, 'vkn_tckn' => $vkn,
                'tax_office' => $dist, 'address' => 'Sanayi Mah. ' . ($k + 1) . '. Cad. No:' . ($k + 20), 'district' => $dist, 'city' => $city,
                'phone' => '0216 ' . mt_rand(100, 999) . ' ' . mt_rand(10, 99) . ' ' . mt_rand(10, 99), 'email' => 'satis@' . $slug . '.test',
                'iban' => 'TR' . mt_rand(10, 99) . '0001' . str_pad((string)mt_rand(1, 999999999), 18, '0', STR_PAD_LEFT),
                'is_efatura_user' => 1, 'efatura_alias' => 'urn:mail:defaultpk@' . $slug . '.test', 'created_at' => $now,
            ]);
        }

        // Ürün / hizmetler: [kod, ad, birim, kdv, satış, alış, stok takibi, hizmet mi]
        $catalog = [
            'tech' => [
                ['YZL-001', 'Yazılım Lisansı (Yıllık)', 'ANN', 20, 18000, 0, 0, 1],
                ['DST-001', 'Teknik Destek Hizmeti', 'HUR', 20, 1500, 0, 0, 1],
                ['DNS-001', 'BT Danışmanlık Hizmeti', 'DAY', 20, 12000, 0, 0, 1],
                ['DZT-014', 'Dizüstü Bilgisayar 14"', 'C62', 20, 32500, 26000, 1, 0],
                ['MON-027', 'Monitör 27" QHD', 'C62', 20, 9800, 7400, 1, 0],
                ['SWT-024', 'Ağ Anahtarı 24 Port', 'C62', 20, 6400, 4800, 1, 0],
                ['KBL-C6', 'Cat6 Ağ Kablosu', 'MTR', 20, 18, 9, 1, 0],
                ['BKM-001', 'Sunucu Bakım Onarım Hizmeti', 'C62', 20, 7500, 0, 0, 1],
            ],
            'food' => [
                ['ZYT-5L', 'Natürel Sızma Zeytinyağı 5 L', 'C62', 1, 1450, 1050, 1, 0],
                ['UN-50', 'Ekmeklik Un 50 kg', 'C62', 1, 1250, 980, 1, 0],
                ['PNR-KG', 'Ezine Peyniri', 'KGM', 1, 420, 310, 1, 0],
                ['ZTN-KG', 'Siyah Zeytin', 'KGM', 1, 260, 175, 1, 0],
                ['RCL-12', 'Vişne Reçeli 12x380 g', 'BX', 1, 980, 690, 1, 0],
                ['KRG-001', 'Soğuk Zincir Nakliye Hizmeti', 'C62', 20, 2500, 0, 0, 1],
                ['AMB-100', 'Ambalaj Kolisi (100 adet)', 'PA', 20, 750, 520, 1, 0],
            ],
            'stationery' => [
                ['A4-500', 'A4 Fotokopi Kağıdı 500 yp.', 'PA', 20, 165, 118, 1, 0],
                ['KLM-12', 'Tükenmez Kalem 12\'li', 'BX', 20, 120, 72, 1, 0],
                ['DFT-A4', 'Spiralli Defter A4', 'C62', 20, 85, 51, 1, 0],
                ['TNR-01', 'Lazer Yazıcı Toneri', 'C62', 20, 1350, 940, 1, 0],
                ['KLS-01', 'Plastik Klasör Geniş', 'C62', 20, 45, 27, 1, 0],
                ['KTP-01', 'Ders Kitabı Seti', 'SET', 0, 950, 700, 1, 0],
            ],
        ][$kind];
        $products = [];
        foreach ($catalog as [$code, $name, $unit, $vat, $sale, $buy, $track, $service]) {
            $products[] = ['id' => DB::insert('products', [
                'company_id' => $cid, 'code' => $code, 'name' => $name, 'unit_code' => $unit, 'vat_rate' => $vat,
                'sale_price' => $sale, 'purchase_price' => $buy, 'track_stock' => $track, 'stock_qty' => $track ? ($sale > 3000 ? mt_rand(50, 80) : mt_rand(600, 900)) : 0,
                'critical_qty' => $track ? 15 : 0, 'is_active' => 1, 'created_at' => $now,
            ]), 'name' => $name, 'unit' => $unit, 'vat' => $vat, 'sale' => $sale, 'buy' => $buy, 'service' => $service];
        }
        $goods = array_values(array_filter($products, fn($p) => $p['buy'] > 0));
        $company = DB::one('SELECT * FROM companies WHERE id = ?', [$cid]);

        // 6 aylık hareketler
        $today = new \DateTimeImmutable('today');
        $sales = [];
        for ($m = 11; $m >= 0; $m--) {
            $monthStart = $today->modify('first day of this month')->modify("-$m months");
            $maxDay = $m === 0 ? (int)$today->format('j') : (int)$monthStart->format('t');
            $saleCount = mt_rand(5, 8);
            for ($s = 0; $s < $saleCount; $s++) {
                $date = $monthStart->modify('+' . mt_rand(0, max(0, $maxDay - 1)) . ' days')->format('Y-m-d');
                $customerId = $contacts['customer'][array_rand($contacts['customer'])];
                $customer = DB::one('SELECT * FROM contacts WHERE id = ?', [$customerId]);
                $lines = [];
                $type = 'SATIS';
                $wCode = null;
                foreach ((array)array_rand($products, mt_rand(1, min(3, count($products)))) as $pk) {
                    $p = $products[$pk];
                    $qty = $p['service'] ? mt_rand(1, 8) : ($p['sale'] > 3000 ? mt_rand(1, 4) : mt_rand(5, 30));
                    $lines[] = ['product_id' => $p['id'], 'name' => $p['name'], 'quantity' => $qty, 'unit_code' => $p['unit'], 'unit_price' => $p['sale'], 'discount_rate' => mt_rand(0, 4) === 0 ? 5 : 0, 'vat_rate' => $p['vat']];
                }
                if ($kind === 'tech' && !$customer['is_person'] && mt_rand(0, 6) === 0) {
                    $type = 'TEVKIFAT';
                    $wCode = '603';
                    $lines = [['product_id' => $products[7]['id'], 'name' => $products[7]['name'], 'quantity' => mt_rand(1, 3), 'unit_code' => 'C62', 'unit_price' => $products[7]['sale'], 'discount_rate' => 0, 'vat_rate' => 20]];
                }
                $docType = !(int)$company['is_efatura_user'] ? 'KAGIT' : ((int)$customer['is_efatura_user'] ? 'EFATURA' : 'EARSIV');
                $profile = $docType === 'EARSIV' ? 'EARSIVFATURA' : (mt_rand(0, 2) === 0 ? 'TICARIFATURA' : 'TEMELFATURA');
                $id = InvoiceService::save($cid, [
                    'contact_id' => $customerId, 'direction' => 'satis', 'doc_type' => $docType, 'profile' => $profile,
                    'invoice_type' => $type, 'withholding_code' => $wCode, 'issue_date' => $date,
                    'issue_time' => sprintf('%02d:%02d:00', mt_rand(9, 17), mt_rand(0, 59)),
                    'due_date' => (new \DateTimeImmutable($date))->modify('+30 days')->format('Y-m-d'), 'currency' => 'TRY',
                ], $lines, null, $userId);
                $sales[] = ['id' => $id, 'date' => $date, 'contact' => $customerId];
            }

            // Alış faturaları
            for ($a = 0; $a < mt_rand(2, 3); $a++) {
                $date = $monthStart->modify('+' . mt_rand(0, max(0, $maxDay - 1)) . ' days')->format('Y-m-d');
                $supplierId = $contacts['supplier'][array_rand($contacts['supplier'])];
                $lines = [];
                foreach ((array)array_rand($goods, mt_rand(1, min(3, count($goods)))) as $gk) {
                    $g = $goods[$gk];
                    $lines[] = ['product_id' => $g['id'], 'name' => $g['name'], 'quantity' => $g['buy'] > 3000 ? mt_rand(2, 5) : mt_rand(12, 35), 'unit_code' => $g['unit'], 'unit_price' => $g['buy'], 'discount_rate' => 0, 'vat_rate' => $g['vat']];
                }
                $purchaseId = InvoiceService::save($cid, [
                    'contact_id' => $supplierId, 'direction' => 'alis', 'doc_type' => 'EFATURA', 'profile' => 'TICARIFATURA', 'invoice_type' => 'SATIS',
                    'number' => 'TDR' . substr($date, 0, 4) . str_pad((string)mt_rand(1, 99999), 9, '0', STR_PAD_LEFT),
                    'issue_date' => $date, 'issue_time' => '10:00:00', 'due_date' => (new \DateTimeImmutable($date))->modify('+45 days')->format('Y-m-d'),
                    'source' => 'GELEN_EFATURA', 'ebelge_status' => 'GELEN',
                ], $lines, null, $userId);
                // Alışların çoğu ödenmiş
                if ($m > 0 && mt_rand(0, 4) > 0) {
                    $inv = DB::one('SELECT payable_total, number FROM invoices WHERE id = ?', [$purchaseId]);
                    DB::insert('transactions', [
                        'company_id' => $cid, 'account_id' => $banka, 'contact_id' => $supplierId, 'invoice_id' => $purchaseId, 'type' => 'odeme',
                        'date' => min(today(), (new \DateTimeImmutable($date))->modify('+' . mt_rand(5, 25) . ' days')->format('Y-m-d')),
                        'amount' => $inv['payable_total'], 'description' => 'Fatura ödemesi ' . $inv['number'], 'created_by' => $userId, 'created_at' => $now,
                    ]);
                }
            }

            // Sabit giderler
            $expenseDate = $monthStart->modify('+' . min(4, $maxDay - 1) . ' days')->format('Y-m-d');
            foreach ([['Kira', $kind === 'stationery' ? 12000 : 25000, $banka], ['Elektrik', mt_rand(2500, 4800), $banka], ['İnternet / Telefon', 1850, $banka], ['Personel Maaş', ['tech' => 85000, 'food' => 60000, 'stationery' => 28000][$kind], $banka], ['Ofis Malzemesi', mt_rand(400, 1500), $kasa]] as [$cat, $amt, $acc]) {
                DB::insert('transactions', [
                    'company_id' => $cid, 'account_id' => $acc, 'type' => 'gider', 'category' => $cat, 'date' => $expenseDate,
                    'amount' => $amt, 'description' => $cat . ' - ' . $monthStart->format('m/Y'), 'created_by' => $userId, 'created_at' => $now,
                ]);
            }
        }

        // Onay + e-Belge durumları + tahsilatlar
        usort($sales, fn($a, $b) => strcmp($a['date'], $b['date']));
        $total = count($sales);
        foreach ($sales as $idx => $s) {
            if ($idx >= $total - 2) {
                continue; // son 2 fatura taslak kalsın
            }
            InvoiceService::approve($cid, $s['id']);
            $inv = DB::one('SELECT * FROM invoices WHERE id = ?', [$s['id']]);
            if ($idx < $total - 5 && $inv['doc_type'] !== 'KAGIT') {
                $status = $inv['profile'] === 'TICARIFATURA' ? 'KABUL' : 'BASARILI';
                DB::update('invoices', ['ebelge_status' => $status, 'ebelge_envelope' => uuid_v4(), 'ebelge_sent_at' => $inv['issue_date'] . ' ' . $inv['issue_time'], 'ebelge_message' => $status === 'KABUL' ? 'Alıcı faturayı KABUL etti.' : 'Fatura başarıyla iletildi.'], 'id = ?', [$s['id']]);
                EBelge\EBelgeService::log($cid, $s['id'], 'Gönderim', $status, 'Demo verisi - gönderim tamamlandı');
            }
            $age = (strtotime(today()) - strtotime($s['date'])) / 86400;
            if ($age > 15 && mt_rand(0, 9) < 7) {
                $payDate = min(today(), (new \DateTimeImmutable($s['date']))->modify('+' . mt_rand(3, 30) . ' days')->format('Y-m-d'));
                $amount = (float)$inv['payable_total'];
                if (mt_rand(0, 5) === 0) {
                    $amount = r2($amount * 0.5); // kısmi tahsilat
                }
                DB::insert('transactions', [
                    'company_id' => $cid, 'account_id' => ($amount < 15000 && mt_rand(0, 2) === 0) ? $kasa : $banka, 'contact_id' => $s['contact'], 'invoice_id' => $s['id'],
                    'type' => 'tahsilat', 'date' => $payDate, 'amount' => $amount, 'description' => 'Fatura tahsilatı ' . $inv['number'],
                    'created_by' => $userId, 'created_at' => $now,
                ]);
            }
        }
    }

    public static function vkn(): string
    {
        $first9 = (string)mt_rand(1, 9);
        for ($i = 0; $i < 8; $i++) {
            $first9 .= (string)mt_rand(0, 9);
        }
        return $first9 . Validator::vknCheckDigit($first9);
    }

    public static function tckn(): string
    {
        $d = [mt_rand(1, 9)];
        for ($i = 1; $i < 9; $i++) {
            $d[] = mt_rand(0, 9);
        }
        $d10 = ((($d[0] + $d[2] + $d[4] + $d[6] + $d[8]) * 7) - ($d[1] + $d[3] + $d[5] + $d[7])) % 10;
        if ($d10 < 0) {
            $d10 += 10;
        }
        $d[] = $d10;
        $d[] = array_sum($d) % 10;
        return implode('', $d);
    }

    private static function slug(string $s): string
    {
        $s = strtr(mb_strtolower($s), ['ı' => 'i', 'ğ' => 'g', 'ü' => 'u', 'ş' => 's', 'ö' => 'o', 'ç' => 'c', 'i̇' => 'i']);
        return substr(preg_replace('/[^a-z0-9]+/', '', $s), 0, 24);
    }
}
