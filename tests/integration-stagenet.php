<?php
// Live integration test for the Laravel adapter. Runs through the real manager and local xmr-pay
// engine against stagenet. Secrets stay in a gitignored external config.

$autoload = getenv('XMRPAY_AUTOLOAD') ?: __DIR__ . '/../vendor/autoload.php';
if (! file_exists($autoload)) {
    echo "SKIP  integration-stagenet: Composer autoload not found\n";
    exit(0);
}
require $autoload;

$cfgPath = getenv('XMRPAY_STAGENET_CONFIG') ?: getenv('HOME') . '/Documents/xmr-pay-php/tests/stagenet.config.php';
if (! file_exists($cfgPath)) {
    echo "SKIP  integration-stagenet: no stagenet config\n";
    exit(0);
}
$c = require $cfgPath;

$pass = 0;
$fail = 0;
function ok($name, $condition, $extra = '') {
    global $pass, $fail;
    if ($condition) { $pass++; echo "PASS  $name\n"; return; }
    $fail++;
    echo "FAIL  $name" . ($extra !== '' ? "  $extra" : '') . "\n";
}
function line_counts($dir): array {
    $names = ['open', 'basic-a', 'basic-b', 'digest-a', 'digest-b', 'redirect', 'collector'];
    $counts = [];
    foreach ($names as $name) {
        $path = $dir . '/' . $name . '.log';
        $counts[$name] = is_file($path) ? count(file($path)) : 0;
    }
    return $counts;
}

$logDir = $c['gateway_log_dir'] ?? null;
$before = $logDir ? line_counts($logDir) : [];
$nodes = $c['node'];
$expectedAuth = $c['auth'] ?? 'none';
$normalized = XmrPay\NodeConfig::normalizeList($nodes);
$authMatches = true;
foreach ($normalized as $node) { if ($node['auth'] !== $expectedAuth) { $authMatches = false; break; } }
ok("every configured node uses $expectedAuth auth", $authMatches);

$xmr = new XmrPay\Laravel\XmrPayManager([
    'address'           => $c['primaryAddress'],
    'view_key'          => $c['viewKey'],
    'network'           => 'stagenet',
    'nodes'             => $nodes,
    'min_confirmations' => 1,
    'scan_blocks'       => 20,
    'scan_budget'       => 20.0,
    'http_timeout'      => 20,
]);

ok('keysValid() matches the configured wallet', $xmr->keysValid());
ok('subaddressFor() derives the funded subaddress', $xmr->subaddressFor((int) $c['orderSubaddressIndex']) === $c['orderSubaddress']);
ok('paymentUri() builds a monero link', str_starts_with($xmr->paymentUri($c['orderSubaddress'], $c['expectedTotalXmr'], 'order'), 'monero:' . $c['orderSubaddress']));
$tip = $xmr->tipHeight();
ok('tipHeight() reads the chain', is_int($tip) && $tip > 0, (string) $tip);

$total = gmp_init(0);
$blockHeight = null;
$minConfirmations = null;
foreach ($c['txids'] as $txid) {
    $result = $xmr->verifyPayment($txid, $c['orderSubaddress'], ['tip' => $tip]);
    $good = ! empty($result['found']) && ! empty($result['commitment_ok']) && empty($result['locked']);
    ok("verifyPayment($txid) is committed and unlocked", $good, json_encode($result));
    if (! empty($result['found'])) {
        $total = gmp_add($total, gmp_init((string) $result['amount_atomic']));
        $confirmations = isset($result['confirmations']) ? (int) $result['confirmations'] : 0;
        $minConfirmations = $minConfirmations === null ? $confirmations : min($minConfirmations, $confirmations);
    }
    $tx = $xmr->scanner()->fetch_tx($txid);
    if (is_array($tx) && isset($tx['_block_height'])) {
        $height = (int) $tx['_block_height'];
        $blockHeight = $blockHeight === null ? $height : min($blockHeight, $height);
    }
}
$totalAtomic = gmp_strval($total);
ok('summed amount matches expected total', XmrPay\Util::pico_to_string($totalAtomic) === $c['expectedTotalXmr']);
ok('payment has more than one confirmation', (int) $minConfirmations > 1, (string) $minConfirmations);

$from = $blockHeight ? max(1, $blockHeight - 2) : (int) $tip;
$first = $xmr->checkOrder((int) $c['orderSubaddressIndex'], $c['expectedTotalXmr'], $from, 1);
$second = $xmr->checkOrder((int) $c['orderSubaddressIndex'], $c['expectedTotalXmr'], $from, 1);
ok('checkOrder() settles the real payment', ! empty($first['paid']) && in_array($c['txids'][0], $first['txids'] ?? [], true), json_encode($first));
ok('repeated checkOrder() is stable', ! empty($second['paid']) && ($second['txids'] ?? []) === ($first['txids'] ?? []), json_encode($second));

$deltas = [];
if ($logDir) {
    $after = line_counts($logDir);
    foreach ($after as $name => $count) { $deltas[$name] = $count - $before[$name]; }
    $onlyExpected = $deltas['digest-a'] > 0;
    foreach ($deltas as $name => $delta) { if ($name !== 'digest-a' && $delta !== 0) { $onlyExpected = false; } }
    ok('proxy audit records only digest-a requests', $onlyExpected, json_encode($deltas));
}

if ($fail === 0 && ! empty($c['artifact'])) {
    $artifact = [
        'platform'           => 'xmr-pay-laravel',
        'auth_scheme'        => $expectedAuth,
        'txid'               => $c['txids'][0],
        'address'            => $c['orderSubaddress'],
        'amount_atomic'      => $totalAtomic,
        'confirmations'      => (int) $minConfirmations,
        'settlement_state'   => ! empty($first['paid']) ? 'paid' : 'pending',
        'idempotent_recheck' => ! empty($second['paid']) && ($second['txids'] ?? []) === ($first['txids'] ?? []),
        'proxy_log_deltas'   => $deltas,
    ];
    file_put_contents($c['artifact'], json_encode($artifact, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
}

echo "\n" . ($fail ? "FAILED ($fail)" : 'ALL GREEN') . "  $pass passed, $fail failed\n";
exit($fail ? 1 : 0);
