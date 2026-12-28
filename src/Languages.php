<?php

declare(strict_types=1);

namespace Zulfu\AzNumberWords;

/**
 * Words and unit names of each language.
 *
 * Unit forms: English [one, many]; Russian [1, 2-4, 5 and more], e.g. ["рубль", "рубля", "рублей"].
 *
 * @internal
 */
final class Languages
{
    /** Zero, minus and the text between the major and the minor unit. */
    public const TEXT = [
        'az' => ['zero' => 'sıfır', 'minus' => 'mənfi', 'and' => ' '],
        'en' => ['zero' => 'zero', 'minus' => 'minus', 'and' => ' and '],
        'ru' => ['zero' => 'ноль', 'minus' => 'минус', 'and' => ' '],
    ];

    /** [major forms, minor forms, major gender, minor gender] */
    public const CURRENCIES = [
        'az' => [
            'AZN' => [['manat'], ['qəpik'], 'm', 'm'],
            'USD' => [['dollar'], ['sent'], 'm', 'm'],
            'EUR' => [['avro'], ['sent'], 'm', 'm'],
            'GBP' => [['funt sterlinq'], ['pens'], 'm', 'm'],
            'TRY' => [['türk lirəsi'], ['quruş'], 'm', 'm'],
            'RUB' => [['rubl'], ['qəpik'], 'm', 'm'],
        ],
        'en' => [
            'AZN' => [['manat'], ['qapik'], 'm', 'm'],
            'USD' => [['dollar', 'dollars'], ['cent', 'cents'], 'm', 'm'],
            'EUR' => [['euro', 'euros'], ['cent', 'cents'], 'm', 'm'],
            'GBP' => [['pound', 'pounds'], ['penny', 'pence'], 'm', 'm'],
            'TRY' => [['Turkish lira'], ['kurus'], 'm', 'm'],
            'RUB' => [['ruble', 'rubles'], ['kopeck', 'kopecks'], 'm', 'm'],
        ],
        'ru' => [
            'AZN' => [['манат', 'маната', 'манатов'], ['гяпик', 'гяпика', 'гяпиков'], 'm', 'm'],
            'USD' => [['доллар', 'доллара', 'долларов'], ['цент', 'цента', 'центов'], 'm', 'm'],
            'EUR' => [['евро'], ['цент', 'цента', 'центов'], 'm', 'm'],
            'GBP' => [['фунт стерлингов', 'фунта стерлингов', 'фунтов стерлингов'], ['пенс', 'пенса', 'пенсов'], 'm', 'm'],
            'TRY' => [['турецкая лира', 'турецкие лиры', 'турецких лир'], ['куруш', 'куруша', 'курушей'], 'f', 'm'],
            'RUB' => [['рубль', 'рубля', 'рублей'], ['копейка', 'копейки', 'копеек'], 'm', 'f'],
        ],
    ];

    /** Scale words by power of 1000. */
    private const SCALES = [
        'az' => ['', 'min', 'milyon', 'milyard', 'trilyon', 'kvadrilyon', 'kvintilyon'],
        'en' => ['', 'thousand', 'million', 'billion', 'trillion', 'quadrillion', 'quintillion'],
        'ru' => ['', '', 'миллион', 'миллиард', 'триллион', 'квадриллион', 'квинтиллион'],
    ];

    private const AZ_ONES = ['', 'bir', 'iki', 'üç', 'dörd', 'beş', 'altı', 'yeddi', 'səkkiz', 'doqquz'];
    private const AZ_TENS = ['', 'on', 'iyirmi', 'otuz', 'qırx', 'əlli', 'altmış', 'yetmiş', 'səksən', 'doxsan'];

    private const EN_SMALL = [
        '', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve', 'thirteen',
        'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen',
    ];
    private const EN_TENS = ['', '', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety'];

    private const RU_ONE = ['m' => 'один', 'f' => 'одна', 'n' => 'одно'];
    private const RU_TWO = ['m' => 'два', 'f' => 'две', 'n' => 'два'];
    private const RU_SMALL = [
        '', '', '', 'три', 'четыре', 'пять', 'шесть', 'семь', 'восемь', 'девять', 'десять', 'одиннадцать', 'двенадцать',
        'тринадцать', 'четырнадцать', 'пятнадцать', 'шестнадцать', 'семнадцать', 'восемнадцать', 'девятнадцать',
    ];
    private const RU_TENS = [
        '', '', 'двадцать', 'тридцать', 'сорок', 'пятьдесят', 'шестьдесят', 'семьдесят', 'восемьдесят', 'девяносто',
    ];
    private const RU_HUNDREDS = [
        '', 'сто', 'двести', 'триста', 'четыреста', 'пятьсот', 'шестьсот', 'семьсот', 'восемьсот', 'девятьсот',
    ];

    /** Words for 1-999. */
    public static function belowThousand(int $n, string $lang, string $gender): string
    {
        $words = [];
        $hundreds = intdiv($n, 100);
        $rest = $n % 100;

        if ($lang === 'az') {
            if ($hundreds > 0) {
                $words[] = $hundreds === 1 ? 'yüz' : self::AZ_ONES[$hundreds] . ' yüz';   // "yüz", not "bir yüz"
            }
            $words[] = self::AZ_TENS[intdiv($rest, 10)];
            $words[] = self::AZ_ONES[$rest % 10];
        } elseif ($lang === 'en') {
            if ($hundreds > 0) {
                $words[] = self::EN_SMALL[$hundreds] . ' hundred';
            }
            $words[] = $rest < 20
                ? self::EN_SMALL[$rest]
                : self::EN_TENS[intdiv($rest, 10)] . ($rest % 10 > 0 ? '-' . self::EN_SMALL[$rest % 10] : '');
        } else {
            $words[] = self::RU_HUNDREDS[$hundreds];
            if ($rest >= 20) {
                $words[] = self::RU_TENS[intdiv($rest, 10)];
                $rest %= 10;
            }
            $words[] = match ($rest) {
                1 => self::RU_ONE[$gender],
                2 => self::RU_TWO[$gender],
                default => self::RU_SMALL[$rest],
            };
        }

        return implode(' ', array_filter($words, static fn (string $word): bool => $word !== ''));
    }

    /** A chunk of 1-999 with its scale word; power 1 is thousand, 2 is million and so on. */
    public static function scale(int $chunk, int $power, string $lang): string
    {
        $word = self::SCALES[$lang][$power];
        if ($lang === 'az' && $power === 1 && $chunk === 1) {
            return $word;   // "min", not "bir min"; larger scales keep "bir"
        }
        if ($lang === 'ru') {
            // "тысяча" is feminine: "две тысячи", but "два миллиона".
            $forms = $power === 1 ? ['тысяча', 'тысячи', 'тысяч'] : [$word, $word . 'а', $word . 'ов'];
            $word = $forms[self::form($chunk, 'ru')];
        }

        return self::belowThousand($chunk, $lang, $lang === 'ru' && $power === 1 ? 'f' : 'm') . ' ' . $word;
    }

    /** Which of the unit forms goes with this number. */
    public static function form(int $n, string $lang): int
    {
        if ($lang === 'az') {
            return 0;
        }
        if ($lang === 'en') {
            return $n === 1 ? 0 : 1;
        }
        $lastTwo = $n % 100;
        $last = $n % 10;
        if ($lastTwo >= 11 && $lastTwo <= 14) {
            return 2;
        }

        return $last === 1 ? 0 : ($last >= 2 && $last <= 4 ? 1 : 2);
    }
}
