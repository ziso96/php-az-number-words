<?php
// Demo page: try the library in the browser. No Composer needed.
declare(strict_types=1);

require __DIR__ . '/src/Languages.php';
require __DIR__ . '/src/NumberToWords.php';

use Zulfu\AzNumberWords\NumberToWords;

$input = trim((string) ($_GET['amount'] ?? '1 250,05'));
$languages = ['az' => 'Azərbaycanca', 'en' => 'English', 'ru' => 'Русский'];
$modes = ['AZN' => 'AZN', 'USD' => 'USD', 'EUR' => 'EUR', 'GBP' => 'GBP', 'TRY' => 'TRY', 'RUB' => 'RUB', 'number' => 'Whole number'];
$lang = is_string($_GET['lang'] ?? null) && isset($languages[$_GET['lang']]) ? $_GET['lang'] : 'az';
$mode = is_string($_GET['mode'] ?? null) && isset($modes[$_GET['mode']]) ? $_GET['mode'] : 'AZN';
$result = '';
$error = '';

try {
    if ($mode === 'number') {
        if (!preg_match('/^-?\d+$/', str_replace(' ', '', $input))) {
            throw new InvalidArgumentException('Enter a whole number.');
        }
        $result = NumberToWords::convert((int) str_replace(' ', '', $input), $lang);
    } else {
        $result = NumberToWords::money($input, lang: $lang, currency: $mode);
    }
} catch (Throwable $e) {
    $error = $e->getMessage();
}

$examples = ['12.50', '1 250,05', '2500000', '0.995', '-3.10', '1000', '101000'];
$h = fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>az-number-words (PHP) — demo</title>
<style>
  :root { --bg:#f6f8fa; --card:#fff; --line:#d0d7de; --text:#1f2328; --muted:#59636e; --accent:#0969da; }
  @media (prefers-color-scheme: dark) { :root { --bg:#0d1117; --card:#151b23; --line:#30363d; --text:#e6edf3; --muted:#9198a1; --accent:#4493f8; } }
  * { box-sizing:border-box; }
  body { margin:0; font:16px/1.5 "Segoe UI", system-ui, sans-serif; background:var(--bg); color:var(--text); }
  .wrap { max-width:720px; margin:0 auto; padding:40px 20px; }
  a { color:var(--accent); }
  h1 { margin:0 0 4px; font-size:26px; }
  .muted { color:var(--muted); }
  form, .out { background:var(--card); border:1px solid var(--line); border-radius:12px; padding:20px; margin-top:20px; }
  .row { display:flex; gap:10px; flex-wrap:wrap; }
  input, select, button { font:inherit; padding:9px 12px; border:1px solid var(--line); border-radius:8px; background:var(--bg); color:var(--text); }
  input { flex:1; min-width:180px; }
  button { background:var(--accent); color:#fff; border-color:var(--accent); cursor:pointer; }
  .ex { margin-top:12px; display:flex; gap:6px; flex-wrap:wrap; }
  .ex a { font-size:13px; padding:2px 10px; border:1px solid var(--line); border-radius:999px; text-decoration:none; }
  .result { font-size:22px; font-weight:600; }
  .err { color:#cf222e; }
  pre { background:var(--bg); border:1px solid var(--line); border-radius:8px; padding:12px; overflow:auto; font-size:13px; }
</style>
</head>
<body>
<div class="wrap">
  <p><a href="../">← All projects</a></p>
  <h1>az-number-words <span class="muted">(PHP)</span></h1>
  <p class="muted">Spells numbers and money amounts out in Azerbaijani, English or Russian words.</p>

  <form method="get">
    <div class="row">
      <input name="amount" value="<?= $h($input) ?>" aria-label="Number or amount" autofocus>
      <select name="lang" aria-label="Language">
        <?php foreach ($languages as $value => $label): ?>
          <option value="<?= $h($value) ?>" <?= $lang === $value ? 'selected' : '' ?>><?= $h($label) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="mode" aria-label="What to write">
        <?php foreach ($modes as $value => $label): ?>
          <option value="<?= $h($value) ?>" <?= $mode === $value ? 'selected' : '' ?>><?= $h($label) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit">Convert</button>
    </div>
    <div class="ex">
      <?php foreach ($examples as $ex): ?>
        <a href="?amount=<?= $h(rawurlencode($ex)) ?>&lang=<?= $lang ?>&mode=<?= $mode === 'number' ? 'AZN' : $mode ?>"><?= $h($ex) ?></a>
      <?php endforeach; ?>
    </div>
  </form>

  <div class="out">
    <?php if ($error): ?>
      <p class="err"><?= $h($error) ?></p>
    <?php else: ?>
      <p class="result"><?= $h($result) ?></p>
    <?php endif; ?>
    <pre><?= $h($mode === 'number'
        ? "NumberToWords::convert({$input}, '{$lang}');"
        : "NumberToWords::money('{$input}', lang: '{$lang}', currency: '{$mode}');") ?></pre>
  </div>
</div>
</body>
</html>
