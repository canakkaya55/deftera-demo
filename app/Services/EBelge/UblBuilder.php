<?php
declare(strict_types=1);

namespace App\Services\EBelge;

use App\Services\Codes;
use DOMDocument;
use DOMElement;

/**
 * UBL-TR 2.1 (CustomizationID TR1.2) e-Fatura / e-Arşiv XML üretici.
 * Eleman sıralaması UBL Invoice-2 XSD sırasına uygundur.
 * Not: Mali mühür / e-imza (ds:Signature) entegratör tarafından eklenir.
 */
final class UblBuilder
{
    private const NS_INV = 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2';
    private const NS_CAC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2';
    private const NS_CBC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2';
    private const NS_EXT = 'urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2';

    private DOMDocument $doc;
    private string $cur = 'TRY';

    /**
     * @param array $invoice  invoices satırı
     * @param array $lines    invoice_lines satırları
     * @param array $supplier Satıcı (companies satırı veya aynı alanlara sahip dizi)
     * @param array $customer Alıcı (contacts satırı)
     */
    public function build(array $invoice, array $lines, array $supplier, array $customer): string
    {
        $this->doc = new DOMDocument('1.0', 'UTF-8');
        $this->doc->formatOutput = true;
        $this->cur = $invoice['currency'] ?: 'TRY';

        $root = $this->doc->createElementNS(self::NS_INV, 'Invoice');
        $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:cac', self::NS_CAC);
        $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:cbc', self::NS_CBC);
        $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:ext', self::NS_EXT);
        $this->doc->appendChild($root);

        $exts = $this->el($root, 'ext:UBLExtensions');
        $ext = $this->el($exts, 'ext:UBLExtension');
        $this->el($ext, 'ext:ExtensionContent');

        $this->cbc($root, 'UBLVersionID', '2.1');
        $this->cbc($root, 'CustomizationID', 'TR1.2');
        $this->cbc($root, 'ProfileID', $invoice['profile']);
        $this->cbc($root, 'ID', (string)$invoice['number']);
        $this->cbc($root, 'CopyIndicator', 'false');
        $this->cbc($root, 'UUID', strtolower($invoice['uuid']));
        $this->cbc($root, 'IssueDate', $invoice['issue_date']);
        $this->cbc($root, 'IssueTime', $invoice['issue_time'] ?: '00:00:00');
        $this->cbc($root, 'InvoiceTypeCode', $invoice['invoice_type']);
        if (!empty($invoice['notes'])) {
            $this->cbc($root, 'Note', (string)$invoice['notes']);
        }
        $this->cbc($root, 'Note', 'Yalnız ' . self::amountInWords((float)$invoice['payable_total'], $this->cur));
        $this->cbc($root, 'DocumentCurrencyCode', $this->cur);
        $this->cbc($root, 'LineCountNumeric', (string)count($lines));

        // Satıcı imza bilgisi (GİB şematron zorunlu alanı)
        $sig = $this->el($root, 'cac:Signature');
        $this->cbc($sig, 'ID', $supplier['vkn'], ['schemeID' => 'VKN_TCKN']);
        $sp = $this->el($sig, 'cac:SignatoryParty');
        $this->partyIdentification($sp, $supplier['vkn']);
        $this->postalAddress($sp, $supplier);
        $att = $this->el($sig, 'cac:DigitalSignatureAttachment');
        $ref = $this->el($att, 'cac:ExternalReference');
        $this->cbc($ref, 'URI', '#Signature_' . $invoice['number']);

        $this->party($this->el($root, 'cac:AccountingSupplierParty'), [
            'id' => $supplier['vkn'], 'title' => $supplier['title'], 'tax_office' => $supplier['tax_office'] ?? '',
            'address' => $supplier['address'] ?? '', 'district' => $supplier['district'] ?? '', 'city' => $supplier['city'] ?? '',
            'country' => 'Türkiye', 'phone' => $supplier['phone'] ?? '', 'email' => $supplier['email'] ?? '',
            'website' => $supplier['website'] ?? '', 'mersis' => $supplier['mersis_no'] ?? '', 'registry' => $supplier['trade_registry_no'] ?? '',
            'is_person' => strlen((string)$supplier['vkn']) === 11, 'first_name' => $supplier['first_name'] ?? '', 'last_name' => $supplier['last_name'] ?? '',
        ]);
        $this->party($this->el($root, 'cac:AccountingCustomerParty'), [
            'id' => $customer['vkn_tckn'] ?: '11111111111', 'title' => $customer['title'], 'tax_office' => $customer['tax_office'] ?? '',
            'address' => $customer['address'] ?? '', 'district' => $customer['district'] ?? '', 'city' => $customer['city'] ?? '',
            'country' => $customer['country'] ?? 'Türkiye', 'phone' => $customer['phone'] ?? '', 'email' => $customer['email'] ?? '',
            'website' => '', 'mersis' => '', 'registry' => '',
            'is_person' => (bool)($customer['is_person'] ?? false) || strlen((string)$customer['vkn_tckn']) === 11,
            'first_name' => $customer['first_name'] ?? '', 'last_name' => $customer['last_name'] ?? '',
        ]);

        if (!empty($invoice['due_date'])) {
            $pt = $this->el($root, 'cac:PaymentTerms');
            $this->cbc($pt, 'Note', 'Son ödeme tarihi');
            $this->cbc($pt, 'PaymentDueDate', $invoice['due_date']);
        }

        // Belge geneli KDV toplamı
        $breakdown = [];
        foreach ($lines as $l) {
            $k = (string)(0 + (float)$l['vat_rate']);
            $breakdown[$k]['base'] = ($breakdown[$k]['base'] ?? 0) + (float)$l['line_total'];
            $breakdown[$k]['vat'] = ($breakdown[$k]['vat'] ?? 0) + (float)$l['vat_amount'];
        }
        ksort($breakdown, SORT_NUMERIC);
        $tt = $this->el($root, 'cac:TaxTotal');
        $this->amount($tt, 'TaxAmount', (float)$invoice['vat_total']);
        foreach ($breakdown as $rate => $b) {
            $this->taxSubtotal($tt, (float)$b['base'], (float)$b['vat'], (float)$rate, $invoice);
        }

        // Tevkifat
        if ($invoice['invoice_type'] === 'TEVKIFAT' && (float)$invoice['withholding_total'] > 0) {
            $wt = $this->el($root, 'cac:WithholdingTaxTotal');
            $this->amount($wt, 'TaxAmount', (float)$invoice['withholding_total']);
            $ws = $this->el($wt, 'cac:TaxSubtotal');
            $this->amount($ws, 'TaxableAmount', (float)$invoice['vat_total']);
            $this->amount($ws, 'TaxAmount', (float)$invoice['withholding_total']);
            $this->cbc($ws, 'Percent', self::n((float)$invoice['withholding_rate'] * 100));
            $wc = $this->el($ws, 'cac:TaxCategory');
            $wts = $this->el($wc, 'cac:TaxScheme');
            $this->cbc($wts, 'Name', Codes::WITHHOLDING[$invoice['withholding_code']][0] ?? 'KDV Tevkifatı');
            $this->cbc($wts, 'TaxTypeCode', (string)$invoice['withholding_code']);
        }

        $lm = $this->el($root, 'cac:LegalMonetaryTotal');
        $this->amount($lm, 'LineExtensionAmount', (float)$invoice['line_ext_total']);
        $this->amount($lm, 'TaxExclusiveAmount', (float)$invoice['line_ext_total']);
        $this->amount($lm, 'TaxInclusiveAmount', (float)$invoice['grand_total']);
        $this->amount($lm, 'AllowanceTotalAmount', (float)$invoice['discount_total']);
        $this->amount($lm, 'PayableAmount', (float)$invoice['payable_total']);

        foreach (array_values($lines) as $i => $l) {
            $il = $this->el($root, 'cac:InvoiceLine');
            $this->cbc($il, 'ID', (string)($i + 1));
            $this->cbc($il, 'InvoicedQuantity', self::n((float)$l['quantity'], 4), ['unitCode' => $l['unit_code'] ?: 'C62']);
            $this->amount($il, 'LineExtensionAmount', (float)$l['line_total']);
            if ((float)$l['discount_amount'] > 0) {
                $ac = $this->el($il, 'cac:AllowanceCharge');
                $this->cbc($ac, 'ChargeIndicator', 'false');
                $this->cbc($ac, 'MultiplierFactorNumeric', self::n((float)$l['discount_rate'] / 100, 4));
                $this->amount($ac, 'Amount', (float)$l['discount_amount']);
                $this->amount($ac, 'BaseAmount', (float)$l['line_total'] + (float)$l['discount_amount']);
            }
            $ltt = $this->el($il, 'cac:TaxTotal');
            $this->amount($ltt, 'TaxAmount', (float)$l['vat_amount']);
            $this->taxSubtotal($ltt, (float)$l['line_total'], (float)$l['vat_amount'], (float)$l['vat_rate'], $invoice);
            $item = $this->el($il, 'cac:Item');
            $this->cbc($item, 'Name', (string)$l['name']);
            if (!empty($l['product_code'])) {
                $sii = $this->el($item, 'cac:SellersItemIdentification');
                $this->cbc($sii, 'ID', (string)$l['product_code']);
            }
            $price = $this->el($il, 'cac:Price');
            $this->cbc($price, 'PriceAmount', self::n((float)$l['unit_price'], 4), ['currencyID' => $this->cur]);
        }

        return $this->doc->saveXML();
    }

    private function taxSubtotal(DOMElement $parent, float $base, float $vat, float $rate, array $invoice): void
    {
        $ts = $this->el($parent, 'cac:TaxSubtotal');
        $this->amount($ts, 'TaxableAmount', $base);
        $this->amount($ts, 'TaxAmount', $vat);
        $this->cbc($ts, 'Percent', self::n($rate));
        $tc = $this->el($ts, 'cac:TaxCategory');
        if ($rate == 0.0) {
            $code = $invoice['exemption_code'] ?: '351';
            $this->cbc($tc, 'TaxExemptionReasonCode', $code);
            $this->cbc($tc, 'TaxExemptionReason', Codes::EXEMPTIONS[$code] ?? 'Diğerleri');
        }
        $sch = $this->el($tc, 'cac:TaxScheme');
        $this->cbc($sch, 'Name', 'KDV');
        $this->cbc($sch, 'TaxTypeCode', '0015');
    }

    private function party(DOMElement $wrapper, array $p): void
    {
        $party = $this->el($wrapper, 'cac:Party');
        if ($p['website']) {
            $this->cbc($party, 'WebsiteURI', $p['website']);
        }
        $this->partyIdentification($party, $p['id']);
        if ($p['mersis']) {
            $this->partyIdentification($party, $p['mersis'], 'MERSISNO');
        }
        if ($p['registry']) {
            $this->partyIdentification($party, $p['registry'], 'TICARETSICILNO');
        }
        if (!$p['is_person']) {
            $pn = $this->el($party, 'cac:PartyName');
            $this->cbc($pn, 'Name', $p['title']);
        }
        $this->postalAddress($party, $p);
        $pts = $this->el($party, 'cac:PartyTaxScheme');
        $ts = $this->el($pts, 'cac:TaxScheme');
        $this->cbc($ts, 'Name', $p['tax_office'] ?: '-');
        if ($p['phone'] || $p['email']) {
            $c = $this->el($party, 'cac:Contact');
            if ($p['phone']) {
                $this->cbc($c, 'Telephone', $p['phone']);
            }
            if ($p['email']) {
                $this->cbc($c, 'ElectronicMail', $p['email']);
            }
        }
        if ($p['is_person']) {
            [$first, $last] = self::splitName($p);
            $person = $this->el($party, 'cac:Person');
            $this->cbc($person, 'FirstName', $first);
            $this->cbc($person, 'FamilyName', $last);
        }
    }

    private function partyIdentification(DOMElement $parent, string $id, ?string $scheme = null): void
    {
        $pi = $this->el($parent, 'cac:PartyIdentification');
        $scheme ??= strlen($id) === 11 ? 'TCKN' : 'VKN';
        $this->cbc($pi, 'ID', $id, ['schemeID' => $scheme]);
    }

    private function postalAddress(DOMElement $parent, array $p): void
    {
        $pa = $this->el($parent, 'cac:PostalAddress');
        $this->cbc($pa, 'StreetName', ($p['address'] ?? '') ?: '-');
        $this->cbc($pa, 'CitySubdivisionName', ($p['district'] ?? '') ?: '-');
        $this->cbc($pa, 'CityName', ($p['city'] ?? '') ?: '-');
        $country = $this->el($pa, 'cac:Country');
        $this->cbc($country, 'Name', ($p['country'] ?? '') ?: 'Türkiye');
    }

    private function el(\DOMNode $parent, string $qname): DOMElement
    {
        $ns = match (strtok($qname, ':')) {
            'cac' => self::NS_CAC,
            'cbc' => self::NS_CBC,
            'ext' => self::NS_EXT,
            default => self::NS_INV,
        };
        $el = $this->doc->createElementNS($ns, $qname);
        $parent->appendChild($el);
        return $el;
    }

    private function cbc(DOMElement $parent, string $name, string $value, array $attrs = []): DOMElement
    {
        $el = $this->el($parent, 'cbc:' . $name);
        $el->appendChild($this->doc->createTextNode($value));
        foreach ($attrs as $k => $v) {
            $el->setAttribute($k, (string)$v);
        }
        return $el;
    }

    private function amount(DOMElement $parent, string $name, float $value): void
    {
        $this->cbc($parent, $name, self::n($value), ['currencyID' => $this->cur]);
    }

    private static function n(float $v, int $dec = 2): string
    {
        return number_format($v, $dec, '.', '');
    }

    private static function splitName(array $p): array
    {
        if ($p['first_name'] || $p['last_name']) {
            return [$p['first_name'] ?: '-', $p['last_name'] ?: '-'];
        }
        $parts = preg_split('/\s+/', trim($p['title'])) ?: ['-'];
        $last = count($parts) > 1 ? array_pop($parts) : '-';
        return [implode(' ', $parts), $last];
    }

    /** Tutarı Türkçe yazıya çevirir: "Bin İki Yüz TL Elli Kuruş" */
    public static function amountInWords(float $amount, string $currency = 'TRY'): string
    {
        $lira = (int)floor($amount + 0.000001);
        $kurus = (int)round(($amount - $lira) * 100);
        if ($kurus === 100) {
            $lira++;
            $kurus = 0;
        }
        $unit = ['TRY' => ['TL', 'Kuruş'], 'USD' => ['Dolar', 'Sent'], 'EUR' => ['Euro', 'Sent'], 'GBP' => ['Sterlin', 'Peni']][$currency] ?? [$currency, ''];
        $s = self::words($lira) . ' ' . $unit[0];
        if ($kurus > 0) {
            $s .= ' ' . self::words($kurus) . ' ' . $unit[1];
        }
        return $s;
    }

    private static function words(int $n): string
    {
        if ($n === 0) {
            return 'Sıfır';
        }
        $ones = ['', 'Bir', 'İki', 'Üç', 'Dört', 'Beş', 'Altı', 'Yedi', 'Sekiz', 'Dokuz'];
        $tens = ['', 'On', 'Yirmi', 'Otuz', 'Kırk', 'Elli', 'Altmış', 'Yetmiş', 'Seksen', 'Doksan'];
        $groups = ['', 'Bin', 'Milyon', 'Milyar', 'Trilyon'];
        $out = [];
        $g = 0;
        while ($n > 0) {
            $chunk = $n % 1000;
            if ($chunk > 0) {
                $h = intdiv($chunk, 100);
                $t = intdiv($chunk % 100, 10);
                $o = $chunk % 10;
                $w = '';
                if ($h > 0) {
                    $w .= ($h > 1 ? $ones[$h] . ' ' : '') . 'Yüz ';
                }
                $w .= trim($tens[$t] . ' ' . $ones[$o]);
                if ($g === 1 && $chunk === 1) {
                    $w = '';
                }
                array_unshift($out, trim($w . ($groups[$g] ? ' ' . $groups[$g] : '')));
            }
            $n = intdiv($n, 1000);
            $g++;
        }
        return trim(implode(' ', $out));
    }
}
