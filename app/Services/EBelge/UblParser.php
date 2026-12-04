<?php
declare(strict_types=1);

namespace App\Services\EBelge;

use DOMDocument;
use DOMXPath;
use RuntimeException;

/**
 * Gelen UBL-TR e-Fatura / e-Arşiv XML dosyasını okur.
 * XXE saldırılarına karşı dış varlık/ağ erişimi kapalıdır.
 */
final class UblParser
{
    public function parse(string $xml): array
    {
        if (trim($xml) === '') {
            throw new RuntimeException('XML içeriği boş.');
        }
        if (preg_match('/<!DOCTYPE/i', $xml)) {
            throw new RuntimeException('DOCTYPE içeren XML dosyaları güvenlik nedeniyle kabul edilmez.');
        }
        $prev = libxml_use_internal_errors(true);
        $doc = new DOMDocument();
        $ok = $doc->loadXML($xml, LIBXML_NONET | LIBXML_NOCDATA | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (!$ok) {
            throw new RuntimeException('Geçersiz XML dosyası.');
        }
        $root = $doc->documentElement;
        if (!$root || $root->localName !== 'Invoice') {
            throw new RuntimeException('Dosya bir UBL fatura (Invoice) belgesi değil.');
        }

        $x = new DOMXPath($doc);
        $x->registerNamespace('inv', 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2');
        $x->registerNamespace('cac', 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2');
        $x->registerNamespace('cbc', 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2');

        $v = fn(string $q, $ctx = null) => trim((string)($x->evaluate('string(' . $q . ')', $ctx ?? $root)));

        $party = function (string $path) use ($x, $v, $root): array {
            $p = $x->query($path . '/cac:Party', $root)->item(0);
            if (!$p) {
                return [];
            }
            $id = '';
            foreach ($x->query('cac:PartyIdentification/cbc:ID', $p) as $node) {
                $scheme = $node->attributes?->getNamedItem('schemeID')?->nodeValue;
                if (in_array($scheme, ['VKN', 'TCKN'], true)) {
                    $id = trim($node->nodeValue);
                    break;
                }
            }
            $first = $v('cac:Person/cbc:FirstName', $p);
            $last = $v('cac:Person/cbc:FamilyName', $p);
            $name = $v('cac:PartyName/cbc:Name', $p) ?: trim($first . ' ' . $last);
            return [
                'vkn_tckn'   => $id,
                'title'      => $name,
                'is_person'  => strlen($id) === 11 ? 1 : 0,
                'first_name' => $first,
                'last_name'  => $last,
                'tax_office' => $v('cac:PartyTaxScheme/cac:TaxScheme/cbc:Name', $p),
                'address'    => $v('cac:PostalAddress/cbc:StreetName', $p),
                'district'   => $v('cac:PostalAddress/cbc:CitySubdivisionName', $p),
                'city'       => $v('cac:PostalAddress/cbc:CityName', $p),
                'phone'      => $v('cac:Contact/cbc:Telephone', $p),
                'email'      => $v('cac:Contact/cbc:ElectronicMail', $p),
            ];
        };

        $lines = [];
        foreach ($x->query('cac:InvoiceLine', $root) as $ln) {
            $qtyNode = $x->query('cbc:InvoicedQuantity', $ln)->item(0);
            $disc = (float)$v('cac:AllowanceCharge[cbc:ChargeIndicator="false"]/cbc:Amount', $ln);
            $base = (float)$v('cac:AllowanceCharge[cbc:ChargeIndicator="false"]/cbc:BaseAmount', $ln);
            $lines[] = [
                'name'          => $v('cac:Item/cbc:Name', $ln) ?: 'Ürün/Hizmet',
                'quantity'      => (float)($qtyNode?->nodeValue ?? 1),
                'unit_code'     => $qtyNode?->attributes?->getNamedItem('unitCode')?->nodeValue ?? 'C62',
                'unit_price'    => (float)$v('cac:Price/cbc:PriceAmount', $ln),
                'discount_rate' => ($disc > 0 && $base > 0) ? round($disc / $base * 100, 2) : 0,
                'vat_rate'      => (float)$v('cac:TaxTotal/cac:TaxSubtotal/cbc:Percent', $ln),
            ];
        }
        if (!$lines) {
            throw new RuntimeException('Faturada satır bulunamadı.');
        }

        return [
            'profile'        => $v('cbc:ProfileID'),
            'number'         => $v('cbc:ID'),
            'uuid'           => strtoupper($v('cbc:UUID')),
            'issue_date'     => $v('cbc:IssueDate'),
            'issue_time'     => $v('cbc:IssueTime'),
            'invoice_type'   => $v('cbc:InvoiceTypeCode') ?: 'SATIS',
            'currency'       => $v('cbc:DocumentCurrencyCode') ?: 'TRY',
            'due_date'       => $v('cac:PaymentTerms/cbc:PaymentDueDate'),
            'withholding_code' => $v('cac:WithholdingTaxTotal/cac:TaxSubtotal/cac:TaxCategory/cac:TaxScheme/cbc:TaxTypeCode'),
            'exemption_code' => $v('cac:TaxTotal/cac:TaxSubtotal/cac:TaxCategory/cbc:TaxExemptionReasonCode'),
            'payable'        => (float)$v('cac:LegalMonetaryTotal/cbc:PayableAmount'),
            'notes'          => $v('cbc:Note'),
            'supplier'       => $party('cac:AccountingSupplierParty'),
            'customer'       => $party('cac:AccountingCustomerParty'),
            'lines'          => $lines,
        ];
    }
}
