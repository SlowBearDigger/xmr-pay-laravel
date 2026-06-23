<?php

namespace XmrPay\Laravel;

use XmrPay\Scanner;
use XmrPay\Util;

/**
 * The Laravel-facing service. A thin, framework-agnostic wrapper over the xmr-pay engine
 * (slowbeardigger/xmr-pay): derive a per-order receiving subaddress, build a payment URI, and
 * verify a payment on-chain with your view key. Non-custodial — it holds your VIEW key only, the
 * money lands straight in your wallet, nothing routes through a third party.
 *
 * Constructed from config (see config/xmr-pay.php); has no Laravel dependency itself, so it can be
 * unit-tested on its own.
 */
class XmrPayManager
{
    private array $config;
    private ?Scanner $scanner = null;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function scanner(): Scanner
    {
        if ($this->scanner === null) {
            $nodes = $this->config['nodes'] ?? [];
            $node  = is_array($nodes) ? implode(',', $nodes) : (string) $nodes;
            $this->scanner = new Scanner($node, $this->config['network'] ?? 'mainnet', (int) ($this->config['http_timeout'] ?? 20));
        }
        return $this->scanner;
    }

    /**
     * The receiving subaddress for an order. Pass a unique index per order (your app assigns it,
     * e.g. an auto-increment column). Index 0 is the primary address itself. Derived from the
     * primary address + view key alone — no spend key.
     */
    public function subaddressFor(int $index): string
    {
        $r = $this->scanner()->subaddress(0, $index, $this->config['view_key'], $this->config['address']);
        return is_array($r) ? ($r['address'] ?? '') : (string) $r;
    }

    /** A `monero:` URI for a QR code or a wallet deep-link. */
    public function paymentUri(string $address, ?string $amountXmr = null, ?string $label = null): string
    {
        $q = [];
        if (null !== $amountXmr) { $q['tx_amount'] = $amountXmr; }
        if ($label) { $q['tx_description'] = $label; }
        return 'monero:' . $address . ($q ? '?' . http_build_query($q) : '');
    }

    /** Confirm the view key really belongs to the configured primary address (a setup check). */
    public function keysValid(): bool
    {
        $v = $this->scanner()->verify_keys($this->config['address'], $this->config['view_key']);
        return ! empty($v['address_valid']) && ! empty($v['key_match']);
    }

    /** Current chain tip (min across configured nodes), or null if no node answered. */
    public function tipHeight(): ?int
    {
        return $this->scanner()->tip_height();
    }

    /** Verify a single transaction paid an address (e.g. a buyer-submitted txid / "I've paid" flow). */
    public function verifyPayment(string $txid, string $address, array $opts = []): array
    {
        $opts += ['require_commitment' => true];
        return $this->scanner()->verify_payment($txid, $address, $this->config['view_key'], $opts);
    }

    /**
     * The main "is this order paid?" call. Scans the order subaddress over [$fromHeight..tip] and
     * sums every confirmed payment, so partial payments and top-ups settle once the total adds up.
     * The scan is BOUNDED (config scan_blocks / scan_budget); for a wide window call it again from
     * the returned `scanned_to` + 1 on the next poll. Returns the summarize_payments verdict plus
     * `subaddress`, `scanned_to`, and `tip`.
     */
    public function checkOrder(int $subaddressIndex, string $expectedXmr, int $fromHeight, ?int $minConf = null): array
    {
        $tip = $this->tipHeight();
        if (null === $tip) {
            return ['paid' => false, 'status' => 'node-error', 'received_pico' => '0', 'subaddress' => '', 'scanned_to' => $fromHeight, 'tip' => null];
        }
        $sub     = $this->subaddressFor($subaddressIndex);
        $minConf = $minConf ?? (int) ($this->config['min_confirmations'] ?? 10);
        $res     = $this->scanner()->scan_all($sub, $this->config['view_key'], $fromHeight, $tip, [
            'tip'         => $tip,
            'max_blocks'  => (int) ($this->config['scan_blocks'] ?? 200),
            'time_budget' => (float) ($this->config['scan_budget'] ?? 8.0),
        ]);
        $rows = $res['matches'] ?? [];
        $sum  = Util::summarize_payments($rows, (string) Util::xmr_to_pico($expectedXmr), '0', $minConf);
        return $sum + ['subaddress' => $sub, 'scanned_to' => $res['scanned_to'] ?? $tip, 'tip' => $tip];
    }
}
