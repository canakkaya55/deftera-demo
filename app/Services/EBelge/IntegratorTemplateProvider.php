<?php
declare(strict_types=1);

namespace App\Services\EBelge;

/**
 * Gerçek özel entegratör bağlantısı için şablon sınıf.
 *
 * Entegratörlerin çoğu SOAP (WSDL) veya REST servis sunar. Tipik akış:
 *   1) Kimlik doğrulama (kullanıcı adı / şifre veya token)
 *   2) checkUser    -> "GetUserList / IsEInvoiceUser" benzeri metot
 *   3) sendEInvoice -> UBL XML base64/zip olarak "SendInvoice" metoduna gönderilir, imzalama entegratörde yapılır
 *   4) queryStatus  -> UUID ile "GetInvoiceStatus"
 *   5) fetchIncoming-> "GetInboxInvoices" + "GetInvoiceUBL"
 *
 * Bu sınıfı kopyalayıp entegratörün dokümanındaki metot adlarıyla doldurun ve
 * ProviderFactory::PROVIDERS listesine ekleyin. Kimlik bilgileri Ayarlar > e-Belge ekranından alınır.
 */
final class IntegratorTemplateProvider implements ProviderInterface
{
    public function __construct(private readonly array $company)
    {
    }

    public function name(): string
    {
        return 'Özel Entegratör (yapılandırılacak)';
    }

    private function notConfigured(): ProviderResult
    {
        return ProviderResult::fail('Özel entegratör bağlantısı henüz yapılandırılmadı. app/Services/EBelge/IntegratorTemplateProvider.php dosyasını entegratörünüzün API dokümanına göre doldurun.');
    }

    /** Örnek: SOAP istemcisi oluşturma */
    private function client(): \SoapClient
    {
        $wsdl = $this->company['ebelge_test_mode'] ? 'https://test.entegrator.example/EFatura?wsdl' : 'https://entegrator.example/EFatura?wsdl';
        return new \SoapClient($wsdl, [
            'login' => $this->company['ebelge_username'],
            'password' => $this->company['ebelge_password'],
            'exceptions' => true,
            'connection_timeout' => 30,
        ]);
    }

    public function testConnection(): ProviderResult
    {
        if (empty($this->company['ebelge_username']) || empty($this->company['ebelge_password'])) {
            return ProviderResult::fail('Entegratör kullanıcı adı ve şifresi girilmemiş.');
        }
        return $this->notConfigured();
    }

    public function checkUser(string $vknTckn): ProviderResult
    {
        return $this->notConfigured();
    }

    public function sendEInvoice(string $ublXml, array $invoice, string $receiverAlias): ProviderResult
    {
        return $this->notConfigured();
    }

    public function sendEArchive(string $ublXml, array $invoice): ProviderResult
    {
        return $this->notConfigured();
    }

    public function queryStatus(array $invoice): ProviderResult
    {
        return $this->notConfigured();
    }

    public function cancelEArchive(array $invoice): ProviderResult
    {
        return $this->notConfigured();
    }

    public function fetchIncoming(): array
    {
        return [];
    }
}
