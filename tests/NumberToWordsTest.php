<?php

declare(strict_types=1);

namespace Zulfu\AzNumberWords\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Zulfu\AzNumberWords\NumberToWords;

final class NumberToWordsTest extends TestCase
{
    public static function numbers(): array
    {
        return [
            [0, 'sıfır'],
            [1, 'bir'],
            [9, 'doqquz'],
            [10, 'on'],
            [11, 'on bir'],
            [20, 'iyirmi'],
            [42, 'qırx iki'],
            [99, 'doxsan doqquz'],
            [100, 'yüz'],
            [101, 'yüz bir'],
            [110, 'yüz on'],
            [200, 'iki yüz'],
            [999, 'doqquz yüz doxsan doqquz'],
            [1000, 'min'],
            [1001, 'min bir'],
            [1100, 'min yüz'],
            [1250, 'min iki yüz əlli'],
            [2000, 'iki min'],
            [10000, 'on min'],
            [100000, 'yüz min'],
            [101000, 'yüz bir min'],
            [1000000, 'bir milyon'],
            [1001000, 'bir milyon min'],
            [2500000, 'iki milyon beş yüz min'],
            [1000000000, 'bir milyard'],
            [1000000000000, 'bir trilyon'],
            [-5, 'mənfi beş'],
            [PHP_INT_MAX, 'doqquz kvintilyon iki yüz iyirmi üç kvadrilyon üç yüz yetmiş iki trilyon otuz altı milyard səkkiz yüz əlli dörd milyon yeddi yüz yetmiş beş min səkkiz yüz yeddi'],
        ];
    }

    #[DataProvider('numbers')]
    public function testConvert(int $number, string $expected): void
    {
        self::assertSame($expected, NumberToWords::convert($number));
    }

    public static function amounts(): array
    {
        return [
            ['12.50', 'on iki manat əlli qəpik'],
            ['12,50', 'on iki manat əlli qəpik'],
            ['1 250,05', 'min iki yüz əlli manat beş qəpik'],
            ['1,250.05', 'min iki yüz əlli manat beş qəpik'],
            ['0.99', 'sıfır manat doxsan doqquz qəpik'],
            ['0.995', 'bir manat'],
            ['7', 'yeddi manat'],
            [7, 'yeddi manat'],
            [12.5, 'on iki manat əlli qəpik'],
            [0.1 + 0.2, 'sıfır manat otuz qəpik'],
            ['-3.10', 'mənfi üç manat on qəpik'],
            ['-0.00', 'sıfır manat'],
        ];
    }

    #[DataProvider('amounts')]
    public function testMoney(string|int|float $amount, string $expected): void
    {
        self::assertSame($expected, NumberToWords::money($amount));
    }

    public function testCustomCurrencyAndZeroMinor(): void
    {
        self::assertSame('on dollar sıfır sent', NumberToWords::money('10', 'dollar', 'sent', true));
    }

    public function testCapitalizeFollowsAzerbaijaniRules(): void
    {
        self::assertSame('İki manat', NumberToWords::money('2', capitalize: true));
        self::assertSame('Üç manat', NumberToWords::money('3', capitalize: true));
        self::assertSame('Mənfi üç manat', NumberToWords::money('-3', capitalize: true));
        self::assertSame('iki manat', NumberToWords::money('2'));
        self::assertSame('Əlli', NumberToWords::capitalizeFirst('əlli'));
        self::assertSame('', NumberToWords::capitalizeFirst(''));
    }

    public function testInvalidAmount(): void
    {
        $this->expectException(InvalidArgumentException::class);
        NumberToWords::money('12abc');
    }

    public function testIntMinIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        NumberToWords::convert(PHP_INT_MIN);
    }
}
