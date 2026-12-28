# az-number-words (PHP)

[![tests](https://github.com/ziso96/php-az-number-words/actions/workflows/tests.yml/badge.svg)](https://github.com/ziso96/php-az-number-words/actions/workflows/tests.yml)

Convert numbers and money amounts to words in **Azerbaijani, English and Russian**: the "amount in words" line that invoices, receipts, contracts and payment orders need.

![az-number-words (PHP) screenshot](docs/screenshot.png)

```php
use Zulfu\AzNumberWords\NumberToWords;

NumberToWords::convert(1250);          // "min iki yüz əlli"
NumberToWords::convert(2500000);       // "iki milyon beş yüz min"
NumberToWords::money('1 250,05');      // "min iki yüz əlli manat beş qəpik"

NumberToWords::convert(21000, 'ru');                               // "двадцать одна тысяча"
NumberToWords::money('12.50', lang: 'en', currency: 'USD');        // "twelve dollars and fifty cents"
NumberToWords::money('2.02', lang: 'ru', currency: 'RUB');         // "два рубля две копейки"
NumberToWords::money('10', 'dollar', 'sent', showZeroMinor: true); // "on dollar sıfır sent"
```

A TypeScript version for the browser and Node.js: [az-number-words](https://github.com/ziso96/az-number-words).

## Installation

```bash
composer require ziso96/az-number-words
```

PHP 8.1 or newer, no other dependencies.

## Languages

Azerbaijani is the default, so code written for 1.1 works without changes.

| `1250.05` | Azerbaijani | English | Russian |
|---|---|---|---|
| AZN | min iki yüz əlli manat beş qəpik | one thousand two hundred fifty manat and five qapik | одна тысяча двести пятьдесят манатов пять гяпиков |
| USD | min iki yüz əlli dollar beş sent | one thousand two hundred fifty dollars and five cents | одна тысяча двести пятьдесят долларов пять центов |

Known currencies: AZN, USD, EUR, GBP, TRY and RUB.

### Azerbaijani

| Input | Output | Rule |
|---|---|---|
| `100` | `yüz` | not "bir yüz" |
| `1000` | `min` | not "bir min" |
| `1100` | `min yüz` | |
| `1000000` | `bir milyon` | "bir" is kept for million and above |
| `-5` | `mənfi beş` | |

### Russian

- The noun follows the number: `один рубль`, `два рубля`, `пять рублей`, `одиннадцать рублей`.
- The number follows the gender: `две копейки`, `две тысячи`, but `два миллиона`. For whole numbers pass `gender: 'f'` or `'n'`.

### Range

Scales up to *kvintilyon* cover the full 64-bit integer range.

## Money amounts

- Accepts `"12.50"`, `"12,50"`, `"1 250,50"`, `"1,250.50"`, integers and floats.
- **Pass strings** for exact results. Floats are rounded to 2 decimals, so `0.1 + 0.2` still gives `otuz qəpik`.
- The third decimal is rounded half up: `"0.995"` becomes `bir manat`.
- Major and minor units are configurable: `manat` / `qəpik` by default.
- `capitalize: true` starts the text with a capital letter by Azerbaijani rules: `İki manat`, not `Iki manat`.

## Tests

```bash
composer install
composer test
```

The tests run on PHP 8.1–8.4 in GitHub Actions.

## License

[MIT](LICENSE)
