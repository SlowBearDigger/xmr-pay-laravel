<?php

$envValues = [];
if (! function_exists('env')) {
    function env($key, $default = null) {
        global $envValues;
        return array_key_exists($key, $envValues) ? $envValues[$key] : $default;
    }
}

$pass = 0;
$fail = 0;
function ok($name, $condition, $extra = '') {
    global $pass, $fail;
    if ($condition) { $pass++; echo "PASS  $name\n"; return; }
    $fail++;
    echo "FAIL  $name" . ($extra !== '' ? "  $extra" : '') . "\n";
}
function load_config(array $values): array {
    global $envValues;
    $envValues = $values;
    return require dirname(__DIR__) . '/config/xmr-pay.php';
}
function contains_closure($value): bool {
    if ($value instanceof Closure) { return true; }
    if (! is_array($value)) { return false; }
    foreach ($value as $item) { if (contains_closure($item)) { return true; } }
    return false;
}

$nodes = [[
    'url'                 => 'http://127.0.0.1:38093',
    'auth'                => 'digest',
    'username'            => 'digest-user',
    'password'            => 'digest-password',
    'allow_insecure_http' => true,
]];
$config = load_config([
    'XMRPAY_NODES_JSON' => json_encode($nodes),
    'XMRPAY_NODES'      => 'https://legacy.example:18081',
]);
ok('structured JSON takes precedence over legacy nodes', $config['nodes'] === $nodes, json_encode($config['nodes']));
ok('cached config shape contains no closures', ! contains_closure($config));

$legacy = load_config(['XMRPAY_NODES' => 'https://node-a.example:18081, https://node-b.example:18081']);
ok('legacy comma-separated nodes remain supported', $legacy['nodes'] === ['https://node-a.example:18081', 'https://node-b.example:18081'], json_encode($legacy['nodes']));

$threw = false;
try { load_config(['XMRPAY_NODES_JSON' => '[invalid-json]']); } catch (JsonException $e) { $threw = true; }
ok('malformed JSON fails closed', $threw);

$package = json_decode(file_get_contents(dirname(__DIR__) . '/composer.json'), true);
ok(
    'package requires an engine release with structured nodes',
    ($package['require']['slowbeardigger/xmr-pay'] ?? '') === '^0.2.0',
    (string) ($package['require']['slowbeardigger/xmr-pay'] ?? '')
);

$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (is_file($autoload)) {
    require $autoload;
} else {
    $engine = dirname(__DIR__, 2) . '/xmr-pay-php';
    if (! is_dir($engine)) {
        echo "SKIP  manager pass-through: Composer autoload and sibling engine are unavailable\n";
        exit($fail ? 1 : 0);
    }
    foreach ([
        'third-party/monero/base58.php',
        'third-party/monero/Varint.php',
        'third-party/monero/Keccak.php',
        'third-party/monero/ed25519.php',
        'third-party/monero/Cryptonote.php',
        'src/NodeConfig.php',
        'src/Util.php',
        'src/Scanner.php',
    ] as $file) { require_once $engine . '/' . $file; }
    require_once dirname(__DIR__) . '/src/XmrPayManager.php';
}

$manager = new XmrPay\Laravel\XmrPayManager(['network' => 'stagenet'] + $config);
$scanner = $manager->scanner();
$property = new ReflectionProperty($scanner, 'nodes');
if (PHP_VERSION_ID < 80100) { $property->setAccessible(true); }
$scannerNodes = $property->getValue($scanner);
ok('manager passes structured nodes to Scanner intact', $scannerNodes === $nodes, json_encode(XmrPay\NodeConfig::publicList($scannerNodes)));
$network = new ReflectionProperty($scanner, 'network');
if (PHP_VERSION_ID < 80100) { $network->setAccessible(true); }
ok('manager test override uses stagenet', $network->getValue($scanner) === 'stagenet', (string) $network->getValue($scanner));

echo "\n" . ($fail ? "FAILED ($fail)" : 'ALL GREEN') . "  $pass passed, $fail failed\n";
exit($fail ? 1 : 0);
