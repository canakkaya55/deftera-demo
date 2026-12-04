<?php
declare(strict_types=1);

namespace App\Services\EBelge;

/**
 * Özel entegratör sözleşmesi.
 * Gerçek bir entegratöre (Uyumsoft, Logo, QNB eSolutions, Foriba/Sovos, İzibiz, Turkcell e-Şirket vb.)
 * bağlanmak için bu arayüzü uygulayan yeni bir sınıf yazıp ProviderFactory'ye eklemeniz yeterlidir.
 */
interface ProviderInterface
{
    /** Sağlayıcı görünen adı */
    public function name(): string;

    /** Bağlantı / kimlik bilgisi testi */
    public function testConnection(): ProviderResult;

    /** VKN/TCKN'nin e-Fatura kayıtlı kullanıcısı olup olmadığını sorgular */
    public function checkUser(string $vknTckn): ProviderResult;

    /** e-Fatura gönderimi (UBL XML) */
    public function sendEInvoice(string $ublXml, array $invoice, string $receiverAlias): ProviderResult;

    /** e-Arşiv fatura raporlama/gönderimi */
    public function sendEArchive(string $ublXml, array $invoice): ProviderResult;

    /** Belge durum sorgulama (UUID ile) */
    public function queryStatus(array $invoice): ProviderResult;

    /** e-Arşiv iptal */
    public function cancelEArchive(array $invoice): ProviderResult;

    /**
     * Gelen e-Faturaları çeker.
     * @return array<int, string> UBL XML listesi
     */
    public function fetchIncoming(): array;
}
