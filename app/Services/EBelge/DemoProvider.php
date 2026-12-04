<?php
declare(strict_types=1);

namespace App\Services\EBelge;

use App\Core\DB;
use App\Services\InvoiceService;

/**
 * Demo / test entegratörü.
 * Gerçek bir entegratör gibi davranır (zarf no üretir, durum akışı simüle eder),
 * ancak hiçbir harici servise bağlanmaz. Satış demosu ve geliştirme için kullanılır.
 */
final class DemoProvider implements ProviderInterface
{
    public function __construct(private readonly array $company)
    {
    }

    public function name(): string
    {
        return 'Demo Entegratör (Test Ortamı)';
    }

    public function testConnection(): ProviderResult
    {
        return ProviderResult::ok('Demo entegratör bağlantısı başarılı. (Test ortamı - GİB\'e gerçek gönderim yapılmaz)');
    }

    public function checkUser(string $vknTckn): ProviderResult
    {
        $row = DB::one('SELECT * FROM gib_users WHERE vkn = ?', [$vknTckn]);
        if ($row) {
            return ProviderResult::ok('e-Fatura kayıtlı kullanıcısı', 'KAYITLI', [
                'title' => $row['title'], 'alias' => $row['alias'], 'registered_at' => $row['registered_at'],
            ]);
        }
        return ProviderResult::ok('e-Fatura kayıtlı kullanıcısı değil (e-Arşiv düzenlenmelidir)', 'KAYITSIZ');
    }

    public function sendEInvoice(string $ublXml, array $invoice, string $receiverAlias): ProviderResult
    {
        if ($receiverAlias === '') {
            return ProviderResult::fail('Alıcı posta kutusu (etiket) bulunamadı. Önce mükellef sorgulaması yapın.');
        }
        return ProviderResult::ok(
            'Fatura zarflanarak alıcı posta kutusuna (' . $receiverAlias . ') iletildi.',
            'GONDERILDI',
            ['envelope' => uuid_v4()]
        );
    }

    public function sendEArchive(string $ublXml, array $invoice): ProviderResult
    {
        return ProviderResult::ok('e-Arşiv faturası oluşturuldu ve GİB raporlama kuyruğuna alındı.', 'BASARILI', ['envelope' => uuid_v4()]);
    }

    public function queryStatus(array $invoice): ProviderResult
    {
        if ($invoice['doc_type'] === 'EARSIV') {
            return ProviderResult::ok('e-Arşiv faturası raporlandı.', 'BASARILI');
        }
        if ($invoice['profile'] === 'TEMELFATURA') {
            return ProviderResult::ok('Fatura alıcıya başarıyla ulaştı.', 'BASARILI');
        }
        // Ticari fatura: alıcının yanıtı simüle edilir (gönderimden 20 sn sonra)
        $sentAt = strtotime((string)$invoice['ebelge_sent_at']) ?: time();
        if (time() - $sentAt < 20) {
            return ProviderResult::ok('Alıcıya ulaştı, ticari yanıt (kabul/red) bekleniyor.', 'GONDERILDI');
        }
        $reject = (hexdec(substr(md5($invoice['uuid']), 0, 2)) % 10) === 0; // ~%10 red
        return $reject
            ? ProviderResult::ok('Alıcı faturayı REDDETTİ. Gerekçe: Fiyat farkı.', 'RED')
            : ProviderResult::ok('Alıcı faturayı KABUL etti.', 'KABUL');
    }

    public function cancelEArchive(array $invoice): ProviderResult
    {
        return ProviderResult::ok('e-Arşiv faturası iptal edildi ve GİB\'e iptal raporu iletildi.', 'IPTAL');
    }

    public function fetchIncoming(): array
    {
        $rand = DB::driver() === 'mysql' ? 'RAND()' : 'RANDOM()';
        $suppliers = DB::all("SELECT * FROM gib_users WHERE vkn <> ? ORDER BY $rand LIMIT 2", [$this->company['vkn']]);
        $catalog = [
            ['Ofis Kağıdı A4 (500 yaprak)', 'PA', 145.00, 20],
            ['Toner Kartuşu', 'C62', 1250.00, 20],
            ['Teknik Danışmanlık Hizmeti', 'HUR', 900.00, 20],
            ['Kargo Taşıma Bedeli', 'C62', 85.00, 20],
            ['Temizlik Malzemesi Seti', 'SET', 420.00, 20],
            ['Gıda Kolisi', 'BX', 650.00, 1],
            ['Kitap - Muhasebe Uygulamaları', 'C62', 310.00, 0],
        ];
        $xmls = [];
        $builder = new UblBuilder();
        foreach ($suppliers as $s) {
            $lines = [];
            $n = random_int(1, 3);
            foreach ((array)array_rand($catalog, $n) as $k) {
                [$name, $unit, $price, $vat] = $catalog[$k];
                $lines[] = ['name' => $name, 'quantity' => random_int(1, 10), 'unit_code' => $unit, 'unit_price' => $price, 'discount_rate' => 0, 'vat_rate' => $vat];
            }
            $calc = InvoiceService::calculate($lines);
            $t = $calc['totals'];
            $inv = [
                'profile' => 'TICARIFATURA', 'number' => 'GLN' . date('Y') . str_pad((string)random_int(1, 999999), 9, '0', STR_PAD_LEFT),
                'uuid' => uuid_v4(), 'issue_date' => date('Y-m-d'), 'issue_time' => date('H:i:s'), 'invoice_type' => 'SATIS',
                'notes' => '', 'currency' => 'TRY', 'due_date' => date('Y-m-d', strtotime('+30 days')),
                'vat_total' => $t['vat_total'], 'withholding_total' => 0, 'withholding_rate' => 0, 'withholding_code' => null,
                'exemption_code' => null, 'line_ext_total' => $t['line_ext_total'], 'grand_total' => $t['grand_total'],
                'discount_total' => $t['discount_total'], 'payable_total' => $t['payable_total'],
            ];
            $supplier = [
                'vkn' => $s['vkn'], 'title' => $s['title'], 'tax_office' => 'Merkez', 'address' => 'Organize Sanayi Bölgesi No:12',
                'district' => 'Merkez', 'city' => 'İstanbul', 'phone' => '0212 000 00 00', 'email' => 'efatura@ornek.test',
            ];
            $customer = [
                'vkn_tckn' => $this->company['vkn'], 'title' => $this->company['title'], 'tax_office' => $this->company['tax_office'],
                'address' => $this->company['address'], 'district' => $this->company['district'], 'city' => $this->company['city'],
                'country' => 'Türkiye', 'is_person' => 0,
            ];
            $xmls[] = $builder->build($inv, $calc['lines'], $supplier, $customer);
        }
        return $xmls;
    }
}
