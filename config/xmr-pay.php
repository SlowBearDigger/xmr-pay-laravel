<?php
// Configure the Laravel payment engine.

$nodeJson = trim((string) env('XMRPAY_NODES_JSON', ''));
if ($nodeJson !== '') {
    $nodes = json_decode($nodeJson, true, 512, JSON_THROW_ON_ERROR);
    if (! is_array($nodes)) {
        throw new UnexpectedValueException('XMRPAY_NODES_JSON must decode to an array or node object.');
    }
} else {
    $nodes = array_values(array_filter(array_map('trim', explode(',', (string) env('XMRPAY_NODES', 'http://node.monerodevs.org:38089')))));
}

return [

    'address' => env('XMRPAY_ADDRESS', ''),

    'view_key' => env('XMRPAY_VIEW_KEY', ''),

    'network' => env('XMRPAY_NETWORK', 'mainnet'),

    'nodes' => $nodes,

    'min_confirmations' => (int) env('XMRPAY_MIN_CONFIRMATIONS', 10),

    'scan_blocks' => (int) env('XMRPAY_SCAN_BLOCKS', 200),
    'scan_budget' => (float) env('XMRPAY_SCAN_BUDGET', 8.0),

    'http_timeout' => (int) env('XMRPAY_HTTP_TIMEOUT', 20),
];
