<?php
// Live integration test for the Laravel adapter: drives the XmrPayManager service end to end against
// a real stagenet node and verifies REAL on-chain payments, proving the adapter wraps the engine
// correctly (parity with the package + the JS library). Runs under plain `php` via Composer's
// autoloader — no full Laravel boot needed (the manager is framework-agnostic).
//
// Reuses the package's gitignored stagenet config if present; SKIPS otherwise.
//   php tests/integration-stagenet.php

require __DIR__ . '/../vendor/autoload.php';

$cfgPath = getenv('HOME') . '/Documents/xmr-pay-php/tests/stagenet.config.php';
if (! file_exists($cfgPath)) {
    echo "SKIP  integration-stagenet — no stagenet config\n";
    exit(0);
}
$c = require $cfgPath;

$xmr = new XmrPay\Laravel\XmrPayManager([
    'address'           => $c['primaryAddress'],
    'view_key'          => $c['viewKey'],
    'network'           => 'stagenet',
    'nodes'             => $c['node'],   // comma-separated list; the manager passes it through
    'min_confirmations' => 1,
]);

$pass = 0; $fail = 0;
function ok($n, $cond, $extra = '') {
    global $pass, $fail;
    if ($cond) { $pass++; echo "PASS  $n\n"; } else { $fail++; echo "FAIL  $n" . ($extra ? "  — $extra" : '') . "\n"; }
}

ok('keysValid() — view key belongs to the address', $xmr->keysValid());
ok('subaddressFor(idx) derives the funded subaddress', $xmr->subaddressFor((int) $c['orderSubaddressIndex']) === $c['orderSubaddress']);
ok('paymentUri() builds a monero: link', str_starts_with($xmr->paymentUri($c['orderSubaddress'], '0.1', 'order #1'), 'monero:' . $c['orderSubaddress']));
$tip = $xmr->tipHeight();
ok('tipHeight() reads the chain', is_int($tip) && $tip > 0, (string) $tip);

$total = gmp_init(0);
foreach ($c['txids'] as $t) {
    $r = $xmr->verifyPayment($t, $c['orderSubaddress'], ['tip' => $tip]);
    ok("verifyPayment($t)", ! empty($r['found']) && ! empty($r['commitment_ok']) && empty($r['locked']), json_encode($r));
    if (! empty($r['found'])) { $total = gmp_add($total, gmp_init((string) $r['amount_atomic'])); }
}
ok('summed amount matches expected (adapter <-> engine <-> JS parity)', XmrPay\Util::pico_to_string(gmp_strval($total)) === $c['expectedTotalXmr'], XmrPay\Util::pico_to_string(gmp_strval($total)));

echo "\n" . ($fail ? "FAILED ($fail)" : 'ALL GREEN') . "  $pass passed, $fail failed\n";
exit($fail ? 1 : 0);
