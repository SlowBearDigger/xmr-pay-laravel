<?php
// Expose payment creation and verification to Laravel.

namespace XmrPay\Laravel;

use XmrPay\Scanner;
use XmrPay\Util;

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
            $this->scanner = new Scanner($nodes, $this->config['network'] ?? 'mainnet', (int) ($this->config['http_timeout'] ?? 20));
        }
        return $this->scanner;
    }

    public function subaddressFor(int $index): string
    {
        $r = $this->scanner()->subaddress(0, $index, $this->config['view_key'], $this->config['address']);
        return is_array($r) ? ($r['address'] ?? '') : (string) $r;
    }

    public function paymentUri(string $address, ?string $amountXmr = null, ?string $label = null): string
    {
        $q = [];
        if (null !== $amountXmr) { $q['tx_amount'] = $amountXmr; }
        if ($label) { $q['tx_description'] = $label; }
        return 'monero:' . $address . ($q ? '?' . http_build_query($q) : '');
    }

    public function keysValid(): bool
    {
        $v = $this->scanner()->verify_keys($this->config['address'], $this->config['view_key']);
        return ! empty($v['address_valid']) && ! empty($v['key_match']);
    }

    public function tipHeight(): ?int
    {
        return $this->scanner()->tip_height();
    }

    public function verifyPayment(string $txid, string $address, array $opts = []): array
    {
        $opts += ['require_commitment' => true];
        return $this->scanner()->verify_payment($txid, $address, $this->config['view_key'], $opts);
    }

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
