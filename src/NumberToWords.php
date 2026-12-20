<?php

declare(strict_types=1);

namespace Zulfu\AzNumberWords;

use InvalidArgumentException;

/**
 * Converts numbers and money amounts to Azerbaijani words.
 *
 *   NumberToWords::convert(1250);      // "min iki yüz əlli"
 *   NumberToWords::money('12.50');     // "on iki manat əlli qəpik"
 */
final class NumberToWords
{
    private const ONES = ['', 'bir', 'iki', 'üç', 'dörd', 'beş', 'altı', 'yeddi', 'səkkiz', 'doqquz'];
    private const TENS = ['', 'on', 'iyirmi', 'otuz', 'qırx', 'əlli', 'altmış', 'yetmiş', 'səksən', 'doxsan'];

    /** Scale words from largest to smallest, keyed by power of 1000. */
    private const SCALES = [
        6 => 'kvintilyon',
        5 => 'kvadrilyon',
        4 => 'trilyon',
        3 => 'milyard',
        2 => 'milyon',
        1 => 'min',
    ];

    public const ZERO = 'sıfır';
    public const MINUS = 'mənfi';

    /**
     * Converts an integer to words. Works for the full 64-bit range except PHP_INT_MIN.
     */
    public static function convert(int $number): string
    {
        if ($number === PHP_INT_MIN) {
            throw new InvalidArgumentException('PHP_INT_MIN is not supported.');
        }
        if ($number === 0) {
            return self::ZERO;
        }
        if ($number < 0) {
            return self::MINUS . ' ' . self::convert(-$number);
        }

        $words = [];
        foreach (self::SCALES as $power => $scaleWord) {
            $unit = 1000 ** $power;
            $chunk = intdiv($number, $unit);
            if ($chunk > 0) {
                // Azerbaijani says "min", not "bir min"; larger scales keep "bir".
                $words[] = ($power === 1 && $chunk === 1)
                    ? $scaleWord
                    : self::belowThousand($chunk) . ' ' . $scaleWord;
                $number %= $unit;
            }
        }
        if ($number > 0) {
            $words[] = self::belowThousand($number);
        }

        return implode(' ', $words);
    }

    /**
     * Converts a money amount to words, e.g. "1 250,05" -> "min iki yüz əlli manat beş qəpik".
     *
     * Pass amounts as strings to avoid floating-point surprises. Floats are rounded to 2 decimals.
     *
     * @param bool $showZeroMinor When true, "12" becomes "on iki manat sıfır qəpik".
     * @param bool $capitalize    When true, starts with a capital letter, as invoices and contracts do.
     */
    public static function money(
        string|int|float $amount,
        string $major = 'manat',
        string $minor = 'qəpik',
        bool $showZeroMinor = false,
        bool $capitalize = false,
    ): string {
        [$negative, $whole, $cents] = self::parseAmount($amount);

        $text = self::convert($whole) . ' ' . $major;
        if ($cents > 0 || $showZeroMinor) {
            $text .= ' ' . self::convert($cents) . ' ' . $minor;
        }

        $text = ($negative ? self::MINUS . ' ' : '') . $text;

        return $capitalize ? self::capitalizeFirst($text) : $text;
    }

    /**
     * Makes the first letter a capital by Azerbaijani rules: "iki" -> "İki", not "Iki".
     * Works without the mbstring extension: only letters that can start a number word need care.
     */
    public static function capitalizeFirst(string $text): string
    {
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

    private static function belowThousand(int $n): string
    {
        $words = [];
        $hundreds = intdiv($n, 100);
        if ($hundreds > 0) {
            // "yüz", not "bir yüz".
            $words[] = $hundreds === 1 ? 'yüz' : self::ONES[$hundreds] . ' yüz';
        }
        $rest = $n % 100;
        if ($rest >= 10) {
            $words[] = self::TENS[intdiv($rest, 10)];
        }
        if ($rest % 10 > 0) {
            $words[] = self::ONES[$rest % 10];
        }

        return implode(' ', $words);
    }
}
