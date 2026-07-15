<?php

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
    // Your Monero PRIMARY address. Payments are received here (and at per-order subaddresses
    // derived from it). This is public.
    'address' => env('XMRPAY_ADDRESS', ''),

    // Your PRIVATE VIEW key. It lets the app READ incoming payments; it can never spend.
    // Keep it in .env, never in version control. Node passwords are sensitive too when configured.
    'view_key' => env('XMRPAY_VIEW_KEY', ''),

    // 'mainnet' | 'stagenet' | 'testnet'. Test on stagenet before going live.
    'network' => env('XMRPAY_NETWORK', 'mainnet'),

    // One or more Monero nodes to read the chain. A public node is fine to start; for serious
    // revenue run your own, or list two so a lagging node can only delay a payment, never confirm
    // it early. No monero-wallet-rpc.
    // XMRPAY_NODES_JSON takes precedence and supports per-node Basic or Digest credentials.
    // The legacy XMRPAY_NODES comma-separated URL list remains supported.
    'nodes' => $nodes,

    // Confirmations required before an order is considered settled. Higher = safer against reorgs.
    'min_confirmations' => (int) env('XMRPAY_MIN_CONFIRMATIONS', 10),

    // Bounds for a single checkOrder() chain scan, so a request never runs long on a shared host.
    // For a wide window, call checkOrder() again from the returned scanned_to+1 on the next poll.
    'scan_blocks' => (int) env('XMRPAY_SCAN_BLOCKS', 200),
    'scan_budget' => (float) env('XMRPAY_SCAN_BUDGET', 8.0),

    'http_timeout' => (int) env('XMRPAY_HTTP_TIMEOUT', 20),
];
