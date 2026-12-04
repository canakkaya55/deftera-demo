<?php
declare(strict_types=1);

namespace App\Services;

final class Validator
{
    /** 10 haneli Vergi Kimlik Numarası algoritma kontrolü */
    public static function vkn(string $vkn): bool
    {
        if (!preg_match('/^\d{10}$/', $vkn)) {
            return false;
        }
        return self::vknCheckDigit(substr($vkn, 0, 9)) === (int)$vkn[9];
    }

    public static function vknCheckDigit(string $first9): int
    {
        $sum = 0;
        for ($i = 0; $i < 9; $i++) {
            $tmp = ((int)$first9[$i] + 9 - $i) % 10;
            if ($tmp === 0) {
                continue;
            }
            $p = ($tmp * (2 ** (9 - $i))) % 9;
            $sum += ($p === 0) ? 9 : $p;
        }
        return (10 - ($sum % 10)) % 10;
    }

    /** 11 haneli T.C. Kimlik Numarası algoritma kontrolü */
    public static function tckn(string $tckn): bool
    {
        if (!preg_match('/^[1-9]\d{10}$/', $tckn)) {
            return false;
        }
        $d = array_map('intval', str_split($tckn));
        $odd = $d[0] + $d[2] + $d[4] + $d[6] + $d[8];
        $even = $d[1] + $d[3] + $d[5] + $d[7];
        $d10 = (($odd * 7) - $even) % 10;
        if ($d10 < 0) {
            $d10 += 10;
        }
        if ($d10 !== $d[9]) {
            return false;
        }
        return (array_sum(array_slice($d, 0, 10)) % 10) === $d[10];
    }

    public static function vknOrTckn(string $v): bool
    {
        return strlen($v) === 10 ? self::vkn($v) : (strlen($v) === 11 && self::tckn($v));
    }

    public static function email(?string $email): bool
    {
        return $email === null || $email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function iban(?string $iban): bool
    {
        if ($iban === null || $iban === '') {
            return true;
        }
        $iban = strtoupper(str_replace(' ', '', $iban));
        if (!preg_match('/^TR\d{24}$/', $iban)) {
            return false;
        }
        $moved = substr($iban, 4) . substr($iban, 0, 4);
        $numeric = '';
        foreach (str_split($moved) as $ch) {
            $numeric .= ctype_alpha($ch) ? (string)(ord($ch) - 55) : $ch;
        }
        $mod = 0;
        foreach (str_split($numeric, 7) as $chunk) {
            $mod = (int)(($mod . $chunk)) % 97;
        }
        return $mod === 1;
    }
}
