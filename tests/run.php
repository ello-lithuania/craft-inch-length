<?php

// php tests/run.php

spl_autoload_register(static function(string $class): void {
    $file = __DIR__ . '/../src/' . basename(str_replace('\\', '/', $class)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

$failed = 0;
$count = 0;
function same(mixed $expected, mixed $actual, string $what): void
{
    global $failed, $count;
    $count++;
    $ok = is_float($expected) ? is_numeric($actual) && abs($expected - $actual) < 1e-6 : $expected === $actual;
    if (!$ok) {
        $failed++;
        echo "FAILED: $what, expected ", var_export($expected, true), ', got ', var_export($actual, true), "\n";
    }
}
function throws(callable $call, string $what): void
{
    try {
        $call();
        same('exception', 'nothing', $what);
    } catch (InvalidArgumentException) {
        same(true, true, $what);
    }
}


foreach ([
    '35' => 35.0, '3,5 cm' => 35.0, '1.2 m' => 1200.0, '1 3/8 in' => 34.925, '1-3/8"' => 34.925, '½"' => 12.7,
    '13/32 inch' => 10.31875, 'abc' => null, '-5' => null, '1/0 in' => null, '1 3/8 kg' => null,
] as $text => $mm) {
    same($mm, \ello\craftinchlength\Length::parse((string)$text), "parse($text)");
}
$value = new \ello\craftinchlength\LengthValue(34.925);
same('34.925 mm (1 3/8 in)', (string)$value, 'exact fraction');
same(1.375, $value->getInches(), 'inches');
same('1 3/8 in', $value->toInput('in'), 'input in inches');
same('3.4925 cm', $value->toInput('cm'), 'input in centimetres');
$value = new \ello\craftinchlength\LengthValue(35, 16);
same('35 mm (≈ 1 3/8 in)', (string)$value, 'rounded fraction');
same(false, $value->getIsExact(), 'not exact');
same('35 mm', $value->toInput('in'), 'input keeps a length without an exact fraction');
same('1/2 in', (string)new \ello\craftinchlength\LengthValue(12.7, 64, 'in'), 'inches only');
same('100 mm', (string)new \ello\craftinchlength\LengthValue(100, 64, 'mm'), 'zeros at the end stay');
same('12.7', json_encode($value = new \ello\craftinchlength\LengthValue(12.7)), 'json');
throws(static fn() => new \ello\craftinchlength\LengthValue(-1), 'negative length');

echo $count - $failed, " of $count passed\n";
exit($failed ? 1 : 0);
