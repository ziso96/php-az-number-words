# az-number-words (PHP)

[![tests](https://github.com/ziso96/php-az-number-words/actions/workflows/tests.yml/badge.svg)](https://github.com/ziso96/php-az-number-words/actions/workflows/tests.yml)

Convert numbers and money amounts to **Azerbaijani words**: the "amount in words" line that invoices, receipts, contracts and payment orders need.

![az-number-words (PHP) screenshot](docs/screenshot.png)

```php
use Zulfu\AzNumberWords\NumberToWords;

NumberToWords::convert(1250);          // "min iki yüz əlli"
NumberToWords::convert(2500000);       // "iki milyon beş yüz min"
NumberToWords::money('1 250,05');      // "min iki yüz əlli manat beş qəpik"
NumberToWords::money('10', 'dollar', 'sent', showZeroMinor: true); // "on dollar sıfır sent"
```

A TypeScript version for the browser and Node.js: [az-number-words](https://github.com/ziso96/az-number-words).

## Installation

```bash
composer require ziso96/az-number-words
```

PHP 8.1 or newer, no other dependencies.

## Language rules it follows

| Input | Output | Rule |
|---|---|---|
| `100` | `yüz` | not "bir yüz" |
| `1000` | `min` | not "bir min" |
| `1100` | `min yüz` | |
| `1000000` | `bir milyon` | "bir" is kept for million and above |
| `-5` | `mənfi beş` | |

Scales up to *kvintilyon* cover the full 64-bit integer range.

## Money amounts

- Accepts `"12.50"`, `"12,50"`, `"1 250,50"`, `"1,250.50"`, integers and floats.
- **Pass strings** for exact results. Floats are rounded to 2 decimals, so `0.1 + 0.2` still gives `otuz qəpik`.
- The third decimal is rounded half up: `"0.995"` becomes `bir manat`.
- Major and minor units are configurable: `manat` / `qəpik` by default.
- `capitalize: true` starts the text with a capital letter by Azerbaijani rules: `İki manat`, not `Iki manat` (on `main`, not in the 1.0.0 package yet).

## Tests

```bash
composer install
composer test
```

The tests run on PHP 8.1–8.4 in GitHub Actions.

## License

[MIT](LICENSE)
