<?php
declare(strict_types=1);

namespace App\Services\EBelge;

/**
 * Doğan e-Portal (Doğan e-Dönüşüm / e-Portal) entegratör sağlayıcısı.
 *
 * Doğan e-Portal REST tabanlı bir servis sunar. Tipik akış:
 *   1) Kimlik doğrulama: kullanıcı adı + şifre ile token (login) alınır.
 *   2) checkUser     -> mükellef/GİB kayıt sorgusu (e-Fatura kullanıcı kontrolü)
 *   3) sendEInvoice  -> UBL-TR XML base64 olarak gönderilir, imzalama/zarflama Doğan tarafında yapılır
 *   4) sendEArchive  -> e-Arşiv faturası gönderimi + GİB raporlama
 *   5) queryStatus   -> UUID (ETTN) ile belge durumu sorgusu
 *   6) fetchIncoming -> gelen kutusu + UBL indirme
 *
 * Kimlik bilgileri ve servis adresi Ayarlar > e-Belge ekranından alınır:
 *   - ebelge_username / ebelge_password : Doğan e-Portal kullanıcı bilgileri
 *   - ebelge_test_mode                  : 1 ise test ortamı
 *
 * NOT: Servis uç adresleri (endpoint) Doğan'ın güncel API dokümanına göre
 * değişebilir. Varsayılan adresler aşağıda sabit; gerekirse firma kaydındaki
 * `ebelge_endpoint` alanı doldurulmuşsa o kullanılır (ör. özel portal adresi).
 */
final class DoganEPortalProvider implements ProviderInterface
{
    private const TEST_BASE = 'https://test-eportal.dogan.com.tr/api';
    private const PROD_BASE  = 'https://eportal.dogan.com.tr/api';

    public function __construct(private readonly array $company)
    {
    }

    public function name(): string
    {
        return 'Doğan e-Portal' . (($this->company['ebelge_test_mode'] ?? 1) ? ' (Test)' : '');
    }

    private function baseUrl(): string
    {
        $custom = trim((string)($this->company['ebelge_endpoint'] ?? ''));
        if ($custom !== '') {
            return rtrim($custom, '/');
        }
        return ($this->company['ebelge_test_mode'] ?? 1) ? self::TEST_BASE : self::PROD_BASE;
    }

    private function hasCreds(): bool
    {
        return trim((string)($this->company['ebelge_username'] ?? '')) !== ''
            && trim((string)($this->company['ebelge_password'] ?? '')) !== '';
    }

    /**
     * Doğan e-Portal'a HTTP isteği. Dönüş: [httpCode, decodedBody(array|null), rawBody, error]
     */
    private function request(string $path, array $payload = [], ?string $token = null, string $method = 'POST'): array
    {
        if (!function_exists('curl_init')) {
            return [0, null, '', 'Sunucuda cURL eklentisi yok; Doğan e-Portal bağlantısı kurulamıyor.'];
        }
        $url = $this->baseUrl() . '/' . ltrim($path, '/');
        $ch = curl_init($url);
        $headers = ['Accept: application/json', 'Content-Type: application/json'];
        if ($token !== null) {
            $headers[] = 'Authorization: Bearer ' . $token;
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_TIMEOUT        => 60,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        if ($method !== 'GET' && $payload) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE));
        }
        $raw  = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);
        if ($raw === false) {
            return [$code, null, '', 'Bağlantı hatası: ' . $err];
        }
        $decoded = json_decode((string)$raw, true);
        return [$code, is_array($decoded) ? $decoded : null, (string)$raw, ''];
    }

    /** Token (oturum) alır. Dönüş: [token|null, hataMesajı] */
    private function login(): array
    {
        [$code, $body, , $err] = $this->request('auth/login', [
            'username' => (string)$this->company['ebelge_username'],
            'password' => (string)$this->company['ebelge_password'],
        ]);
        if ($err !== '') {
            return [null, $err];
        }
        $token = $body['token'] ?? $body['accessToken'] ?? $body['access_token'] ?? null;
        if ($code >= 200 && $code < 300 && $token) {
            return [(string)$token, ''];
        }
        $msg = $body['message'] ?? $body['error'] ?? ('Giriş başarısız (HTTP ' . $code . ').');
        return [null, (string)$msg];
    }

    public function testConnection(): ProviderResult
    {
        if (!$this->hasCreds()) {
            return ProviderResult::fail('Doğan e-Portal kullanıcı adı ve şifresi girilmemiş (Ayarlar > e-Belge).');
        }
        [$token, $err] = $this->login();
        if (!$token) {
            return ProviderResult::fail('Doğan e-Portal bağlantısı kurulamadı: ' . $err);
        }
        return ProviderResult::ok('Doğan e-Portal bağlantısı başarılı. Ortam: ' . (($this->company['ebelge_test_mode'] ?? 1) ? 'TEST' : 'CANLI') . '.');
    }

    public function checkUser(string $vknTckn): ProviderResult
    {
        if (!$this->hasCreds()) {
            return ProviderResult::fail('Doğan e-Portal kimlik bilgileri eksik.');
        }
        [$token, $err] = $this->login();
        if (!$token) {
            return ProviderResult::fail('Giriş yapılamadı: ' . $err);
        }
        [$code, $body, , $reqErr] = $this->request('einvoice/check-user', ['identifier' => $vknTckn], $token);
        if ($reqErr !== '') {
            return ProviderResult::fail($reqErr);
        }
        if ($code < 200 || $code >= 300) {
            return ProviderResult::fail($body['message'] ?? ('Mükellef sorgusu başarısız (HTTP ' . $code . ').'));
        }
        $registered = (bool)($body['isEInvoiceUser'] ?? $body['registered'] ?? false);
        $alias = $body['alias'] ?? ($body['aliases'][0]['name'] ?? null);
        return ProviderResult::ok(
            $registered ? 'Mükellef e-Fatura kullanıcısı.' : 'Mükellef e-Fatura kullanıcısı değil (e-Arşiv düzenleyin).',
            $registered ? 'KAYITLI' : 'KAYITSIZ',
            $alias ? ['alias' => $alias] : []
        );
    }

    public function sendEInvoice(string $ublXml, array $invoice, string $receiverAlias): ProviderResult
    {
        return $this->sendDocument($ublXml, $invoice, 'einvoice/send', [
            'receiverAlias' => $receiverAlias,
            'documentType'  => 'EINVOICE',
        ]);
    }

    public function sendEArchive(string $ublXml, array $invoice): ProviderResult
    {
        return $this->sendDocument($ublXml, $invoice, 'earchive/send', [
            'documentType' => 'EARCHIVE',
        ]);
    }

    private function sendDocument(string $ublXml, array $invoice, string $path, array $extra): ProviderResult
    {
        if (!$this->hasCreds()) {
            return ProviderResult::fail('Doğan e-Portal kimlik bilgileri eksik.');
        }
        [$token, $err] = $this->login();
        if (!$token) {
            return ProviderResult::fail('Giriş yapılamadı: ' . $err);
        }
        $payload = array_merge([
            'uuid'    => $invoice['uuid'] ?? null,
            'number'  => $invoice['number'] ?? null,
            'ublBase64' => base64_encode($ublXml),
        ], $extra);
        [$code, $body, , $reqErr] = $this->request($path, $payload, $token);
        if ($reqErr !== '') {
            return ProviderResult::fail($reqErr);
        }
        if ($code < 200 || $code >= 300) {
            return ProviderResult::fail($body['message'] ?? ('Gönderim başarısız (HTTP ' . $code . ').'), 'HATA');
        }
        $envelope = $body['envelopeId'] ?? $body['envelopeUUID'] ?? null;
        return ProviderResult::ok(
            $body['message'] ?? 'Belge Doğan e-Portal\'a iletildi.',
            $body['status'] ?? 'GONDERILDI',
            $envelope ? ['envelope' => $envelope] : []
        );
    }

    public function queryStatus(array $invoice): ProviderResult
    {
        if (!$this->hasCreds()) {
            return ProviderResult::fail('Doğan e-Portal kimlik bilgileri eksik.');
        }
        [$token, $err] = $this->login();
        if (!$token) {
            return ProviderResult::fail('Giriş yapılamadı: ' . $err);
        }
        [$code, $body, , $reqErr] = $this->request('document/status', ['uuid' => $invoice['uuid'] ?? ''], $token);
        if ($reqErr !== '') {
            return ProviderResult::fail($reqErr);
        }
        if ($code < 200 || $code >= 300) {
            return ProviderResult::fail($body['message'] ?? ('Durum sorgusu başarısız (HTTP ' . $code . ').'));
        }
        return ProviderResult::ok($body['message'] ?? 'Durum alındı.', $body['status'] ?? null);
    }

    public function cancelEArchive(array $invoice): ProviderResult
    {
        if (!$this->hasCreds()) {
            return ProviderResult::fail('Doğan e-Portal kimlik bilgileri eksik.');
        }
        [$token, $err] = $this->login();
        if (!$token) {
            return ProviderResult::fail('Giriş yapılamadı: ' . $err);
        }
        [$code, $body, , $reqErr] = $this->request('earchive/cancel', [
            'uuid'   => $invoice['uuid'] ?? '',
            'reason' => 'Satıcı iptali',
        ], $token);
        if ($reqErr !== '') {
            return ProviderResult::fail($reqErr);
        }
        if ($code < 200 || $code >= 300) {
            return ProviderResult::fail($body['message'] ?? ('İptal başarısız (HTTP ' . $code . ').'));
        }
        return ProviderResult::ok($body['message'] ?? 'e-Arşiv faturası iptal edildi.', 'IPTAL');
    }

    public function fetchIncoming(): array
    {
        if (!$this->hasCreds()) {
            return [];
        }
        [$token, $err] = $this->login();
        if (!$token) {
            return [];
        }
        [$code, $body] = $this->request('einvoice/inbox', [], $token, 'GET');
        if ($code < 200 || $code >= 300 || !is_array($body)) {
            return [];
        }
        $items = $body['invoices'] ?? $body['documents'] ?? [];
        $out = [];
        foreach ($items as $item) {
            $b64 = $item['ublBase64'] ?? $item['ubl'] ?? null;
            if ($b64) {
                $xml = base64_decode((string)$b64, true);
                if ($xml !== false && $xml !== '') {
                    $out[] = $xml;
                }
            }
        }
        return $out;
    }
}
