<?php
declare(strict_types=1);

namespace App\Services;

/**
 * GİB / UBL-TR kod listeleri.
 * Mevzuat değişikliklerinde (oran, kod) bu dosyadan güncelleme yapılabilir.
 */
final class Codes
{
    /** UN/ECE Rec.20 birim kodları (UBL-TR) */
    public const UNITS = [
        'C62' => 'Adet',
        'KGM' => 'Kilogram',
        'GRM' => 'Gram',
        'LTR' => 'Litre',
        'MTR' => 'Metre',
        'MTK' => 'Metrekare',
        'MTQ' => 'Metreküp',
        'HUR' => 'Saat',
        'DAY' => 'Gün',
        'MON' => 'Ay',
        'ANN' => 'Yıl',
        'BX'  => 'Kutu',
        'PA'  => 'Paket',
        'SET' => 'Set',
        'KWH' => 'Kilovatsaat',
    ];

    public const VAT_RATES = [0, 1, 10, 20];

    public const CURRENCIES = ['TRY' => 'Türk Lirası', 'USD' => 'ABD Doları', 'EUR' => 'Euro', 'GBP' => 'İngiliz Sterlini'];

    /** Fatura tipleri (InvoiceTypeCode) */
    public const INVOICE_TYPES = [
        'SATIS'    => 'Satış',
        'IADE'     => 'İade',
        'TEVKIFAT' => 'Tevkifatlı',
        'ISTISNA'  => 'İstisna',
    ];

    /** Senaryolar (ProfileID) */
    public const PROFILES = [
        'TEMELFATURA'  => 'Temel Fatura',
        'TICARIFATURA' => 'Ticari Fatura',
        'EARSIVFATURA' => 'e-Arşiv Fatura',
    ];

    /** KDV tevkifat kodları: kod => [açıklama, oran] */
    public const WITHHOLDING = [
        '601' => ['Yapım işleri ile bu işlerle birlikte ifa edilen mühendislik-mimarlık ve etüt-proje hizmetleri', 0.4],
        '602' => ['Etüt, plan-proje, danışmanlık, denetim ve benzeri hizmetler', 0.9],
        '603' => ['Makine, teçhizat, demirbaş ve taşıtlara ait tadil, bakım ve onarım hizmetleri', 0.7],
        '604' => ['Yemek servis hizmeti', 0.5],
        '605' => ['Organizasyon hizmeti', 0.5],
        '606' => ['İşgücü temin hizmetleri', 0.9],
        '607' => ['Özel güvenlik hizmeti', 0.9],
        '608' => ['Yapı denetim hizmetleri', 0.9],
        '609' => ['Fason olarak yaptırılan tekstil ve konfeksiyon işleri', 0.7],
        '612' => ['Temizlik hizmeti', 0.9],
        '613' => ['Çevre ve bahçe bakım hizmetleri', 0.9],
        '614' => ['Servis taşımacılığı hizmeti', 0.5],
    ];

    /** KDV istisna / muafiyet sebep kodları: kod => açıklama */
    public const EXEMPTIONS = [
        '301' => '11/1-a Mal ihracatı',
        '302' => '11/1-a Hizmet ihracatı',
        '350' => 'Diğerleri',
        '351' => 'KDV - İstisna olmayan diğer',
    ];

    public const EXPENSE_CATEGORIES = [
        'Kira', 'Elektrik', 'Su', 'Doğalgaz', 'İnternet / Telefon', 'Personel Maaş', 'SGK Prim', 'Vergi',
        'Yakıt', 'Kargo', 'Ofis Malzemesi', 'Yemek', 'Banka Masrafı', 'Muhasebe Ücreti', 'Reklam', 'Diğer',
    ];

    public const INCOME_CATEGORIES = ['Faiz Geliri', 'Kira Geliri', 'Kur Farkı', 'Diğer Gelir'];
}
