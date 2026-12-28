<?php

declare(strict_types=1);

namespace Zulfu\AzNumberWords\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Zulfu\AzNumberWords\NumberToWords;

final class LanguagesTest extends TestCase
{
    public static function numbers(): array
    {
        return [
            [0, 'en', 'zero'],
            [13, 'en', 'thirteen'],
            [21, 'en', 'twenty-one'],
            [115, 'en', 'one hundred fifteen'],
            [1250, 'en', 'one thousand two hundred fifty'],
            [1000019, 'en', 'one million nineteen'],
            [-5, 'en', 'minus five'],
            [0, 'ru', 'ноль'],
            [40, 'ru', 'сорок'],
            [1000, 'ru', 'одна тысяча'],
            [2000, 'ru', 'две тысячи'],
            [11000, 'ru', 'одиннадцать тысяч'],
            [21000, 'ru', 'двадцать одна тысяча'],
            [112000, 'ru', 'сто двенадцать тысяч'],
            [2000000, 'ru', 'два миллиона'],
            [-5, 'ru', 'минус пять'],
        ];
    }

    #[DataProvider('numbers')]
    public function testConvert(int $number, string $lang, string $expected): void
    {
        self::assertSame($expected, NumberToWords::convert($number, $lang));
    }

    public static function amounts(): array
    {
        return [
            ['12.50', 'en', 'USD', 'twelve dollars and fifty cents'],
            ['1.01', 'en', 'USD', 'one dollar and one cent'],
            ['1.01', 'en', 'GBP', 'one pound and one penny'],
            ['1 250,05', 'en', 'AZN', 'one thousand two hundred fifty manat and five qapik'],
            ['1.01', 'ru', 'RUB', 'один рубль одна копейка'],
            ['2.02', 'ru', 'RUB', 'два рубля две копейки'],
            ['5.05', 'ru', 'RUB', 'пять рублей пять копеек'],
            ['11.12', 'ru', 'RUB', 'одиннадцать рублей двенадцать копеек'],
            ['1121.21', 'ru', 'RUB', 'одна тысяча сто двадцать один рубль двадцать одна копейка'],
            ['2', 'ru', 'TRY', 'две турецкие лиры'],
            ['12.50', 'ru', 'AZN', 'двенадцать манатов пятьдесят гяпиков'],
            ['3', 'ru', 'EUR', 'три евро'],
            ['2.10', 'az', 'TRY', 'iki türk lirəsi on quruş'],
        ];
    }

    #[DataProvider('amounts')]
    public function testMoney(string $amount, string $lang, string $currency, string $expected): void
    {
        self::assertSame($expected, NumberToWords::money($amount, lang: $lang, currency: $currency));
    }

    public function testRussianGender(): void
    {
        self::assertSame('одна', NumberToWords::convert(1, 'ru', 'f'));
        self::assertSame('двадцать две', NumberToWords::convert(22, 'ru', 'f'));
        self::assertSame('одно', NumberToWords::convert(1, 'ru', 'n'));
    }

    public function testCapitalize(): void
    {
        self::assertSame('Восемь манатов', NumberToWords::money('8', capitalize: true, lang: 'ru'));
        self::assertSame('Семь манатов', NumberToWords::money('7', capitalize: true, lang: 'ru'));
        self::assertSame('Eight manat', NumberToWords::money('8', capitalize: true, lang: 'en'));
        self::assertSame('Invoice', NumberToWords::capitalizeFirst('invoice', 'en'));
    }

    public function testUnknownLanguageIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        NumberToWords::convert(1, 'xx');
    }

    public function testUnknownCurrencyIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        NumberToWords::money('1', currency: 'XXX');
    }

    public function testEveryNumberHasItsOwnWords(): void
    {
        foreach (['az', 'en', 'ru'] as $lang) {
            $seen = [];
            for ($n = 0; $n <= 50_000; $n++) {
                $seen[NumberToWords::convert($n, $lang)] = true;
            }
            self::assertCount(50_001, $seen);
            self::assertSame([], preg_grep('/\s{2}|^\s|\s$/', array_keys($seen)));
        }
    }
}
