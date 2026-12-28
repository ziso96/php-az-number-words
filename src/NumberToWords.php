<?php

declare(strict_types=1);

namespace Zulfu\AzNumberWords;

use InvalidArgumentException;

/**
 * Converts numbers and money amounts to words in Azerbaijani, English and Russian.
 *
 *   NumberToWords::convert(1250);                               // "min iki yüz əlli"
 *   NumberToWords::convert(1250, 'ru');                         // "одна тысяча двести пятьдесят"
 *   NumberToWords::money('12.50');                              // "on iki manat əlli qəpik"
 *   NumberToWords::money('12.50', lang: 'en', currency: 'USD'); // "twelve dollars and fifty cents"
 */
final class NumberToWords
{
    public const ZERO = 'sıfır';
    public const MINUS = 'mənfi';

    /**
     * Converts an integer to words. Works for the full 64-bit range except PHP_INT_MIN.
     *
     * @param string $lang   "az", "en" or "ru".
     * @param string $gender Russian only: "m" (один), "f" (одна) or "n" (одно).
     */
    public static function convert(int $number, string $lang = 'az', string $gender = 'm'): string
    {
        if (!isset(Languages::TEXT[$lang])) {
            throw new InvalidArgumentException("Unknown language: {$lang}");
        }
        if (!in_array($gender, ['m', 'f', 'n'], true)) {
            throw new InvalidArgumentException("Unknown gender: {$gender}");
        }
        if ($number === PHP_INT_MIN) {
            throw new InvalidArgumentException('PHP_INT_MIN is not supported.');
        }
        if ($number === 0) {
            return Languages::TEXT[$lang]['zero'];
        }
        if ($number < 0) {
            return Languages::TEXT[$lang]['minus'] . ' ' . self::convert(-$number, $lang, $gender);
        }

        $words = [];
        for ($power = 6; $power > 0; $power--) {
            $unit = 1000 ** $power;
            $chunk = intdiv($number, $unit);
            if ($chunk > 0) {
                $words[] = Languages::scale($chunk, $power, $lang);
                $number %= $unit;
            }
        }
        if ($number > 0) {
            $words[] = Languages::belowThousand($number, $lang, $gender);
        }

        return implode(' ', $words);
    }

    /**
     * Converts a money amount to words, e.g. "1 250,05" -> "min iki yüz əlli manat beş qəpik".
     *
     * Pass amounts as strings to avoid floating-point surprises. Floats are rounded to 2 decimals.
     *
     * @param string|null $major         Your own major unit. Replaces the one from $currency.
     * @param string|null $minor         Your own minor unit. Replaces the one from $currency.
     * @param bool        $showZeroMinor When true, "12" becomes "on iki manat sıfır qəpik".
     * @param bool        $capitalize    When true, starts with a capital letter, as invoices and contracts do.
     * @param string      $lang          "az", "en" or "ru".
     * @param string      $currency      AZN, USD, EUR, GBP, TRY or RUB.
     */
    public static function money(
        string|int|float $amount,
        ?string $major = null,
        ?string $minor = null,
        bool $showZeroMinor = false,
        bool $capitalize = false,
        string $lang = 'az',
        string $currency = 'AZN',
    ): string {
        if (!isset(Languages::TEXT[$lang])) {
            throw new InvalidArgumentException("Unknown language: {$lang}");
        }
        $units = Languages::CURRENCIES[$lang][$currency] ?? throw new InvalidArgumentException("Unknown currency: {$currency}");
        [$majorForms, $minorForms, $majorGender, $minorGender] = $units;
        if ($major !== null) {
            [$majorForms, $majorGender] = [[$major], 'm'];
        }
        if ($minor !== null) {
            [$minorForms, $minorGender] = [[$minor], 'm'];
        }
        [$negative, $whole, $cents] = self::parseAmount($amount);

        $text = self::withUnit($whole, $majorForms, $lang, $majorGender);
        if ($cents > 0 || $showZeroMinor) {
            $text .= Languages::TEXT[$lang]['and'] . self::withUnit($cents, $minorForms, $lang, $minorGender);
        }
        if ($negative) {
            $text = Languages::TEXT[$lang]['minus'] . ' ' . $text;
        }

        return $capitalize ? self::capitalizeFirst($text, $lang) : $text;
    }

    /** @param list<string> $forms */
    private static function withUnit(int $number, array $forms, string $lang, string $gender): string
    {
        return self::convert($number, $lang, $gender) . ' ' . $forms[min(Languages::form($number, $lang), count($forms) - 1)];
    }

    /**
     * Makes the first letter a capital by Azerbaijani rules: "iki" -> "İki", not "Iki".
     * Works without the mbstring extension: only letters that can start a number word need care.
     */
    public static function capitalizeFirst(string $text, string $lang = 'az'): string
    {
        if ($lang !== 'az' && str_starts_with($text, 'i')) {
            return ucfirst($text);
        }
        // Russian letters: а-п and р-я are two neighbouring blocks in UTF-8.
        if (preg_match('/^\xD0[\xB0-\xBF]/', $text)) {
            return "\xD0" . chr(ord($text[1]) - 0x20) . substr($text, 2);
        }
        if (preg_match('/^\xD1[\x80-\x8F]/', $text)) {
            return "\xD0" . chr(ord($text[1]) + 0x20) . substr($text, 2);
        }
        foreach (['i' => 'İ', 'ı' => 'I', 'ə' => 'Ə', 'ü' => 'Ü', 'ö' => 'Ö', 'ç' => 'Ç', 'ş' => 'Ş', 'ğ' => 'Ğ'] as $small => $capital) {
            if (str_starts_with($text, $small)) {
                return $capital . substr($text, strlen($small));
            }
        }

        return ucfirst($text);
    }

    /**
     * @return array{0: bool, 1: int, 2: int} [negative, whole part, cents]
     */
    private static function parseAmount(string|int|float $amount): array
    {
        if (is_int($amount)) {
            return [$amount < 0, abs($amount), 0];
        }
        if (is_float($amount)) {
            if (!is_finite($amount)) {
                throw new InvalidArgumentException('Amount must be a finite number.');
            }
            $amount = number_format($amount, 2, '.', '');
        }

        // Accept "1 250,50", "1,250.50", "1250.5", "-12".
        $clean = str_replace([' ', "\u{00A0}"], '', trim($amount));
        if (preg_match('/^-?\d{1,3}(,\d{3})+(\.\d+)?$/', $clean)) {
            $clean = str_replace(',', '', $clean);        // 1,250.50
        } else {
            $clean = str_replace(',', '.', $clean);       // 1250,50
        }
        if (!preg_match('/^(-?)(\d+)(?:\.(\d+))?$/', $clean, $m)) {
            throw new InvalidArgumentException("Invalid amount: {$amount}");
        }

        $whole = $m[2];
        $fraction = $m[3] ?? '';
        $cents = (int) str_pad(substr($fraction, 0, 2), 2, '0');
        // Round half up on the third decimal digit.
        if (strlen($fraction) > 2 && (int) $fraction[2] >= 5) {
            $cents++;
        }
        if (strlen(ltrim($whole, '0')) > 18) {
            throw new InvalidArgumentException('Amount is too large.');
        }
        $wholeInt = (int) $whole;
        if ($cents === 100) {
            $wholeInt++;
            $cents = 0;
        }

        return [$m[1] === '-' && ($wholeInt > 0 || $cents > 0), $wholeInt, $cents];
    }
}
