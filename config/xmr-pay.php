<?php

return [
    // Your Monero PRIMARY address. Payments are received here (and at per-order subaddresses
    // derived from it). This is public.
    'address' => env('XMRPAY_ADDRESS', ''),

    // Your PRIVATE VIEW key. It lets the app READ incoming payments; it can never spend.
    // Keep it in .env, never in version control. This is the only sensitive value.
    'view_key' => env('XMRPAY_VIEW_KEY', ''),

    // 'mainnet' | 'stagenet' | 'testnet'. Test on stagenet before going live.
    'network' => env('XMRPAY_NETWORK', 'mainnet'),

    // One or more Monero nodes to read the chain. A public node is fine to start; for serious
    // revenue run your own, or list two so a lagging node can only delay a payment, never confirm
    // it early. No monero-wallet-rpc.
    'nodes' => array_filter(array_map('trim', explode(',', env('XMRPAY_NODES', 'http://node.monerodevs.org:38089')))),

    // Confirmations required before an order is considered settled. Higher = safer against reorgs.
    'min_confirmations' => (int) env('XMRPAY_MIN_CONFIRMATIONS', 10),

    // Bounds for a single checkOrder() chain scan, so a request never runs long on a shared host.
    // For a wide window, call checkOrder() again from the returned scanned_to+1 on the next poll.
    'scan_blocks' => (int) env('XMRPAY_SCAN_BLOCKS', 200),
    'scan_budget' => (float) env('XMRPAY_SCAN_BUDGET', 8.0),

    'http_timeout' => (int) env('XMRPAY_HTTP_TIMEOUT', 20),
];
