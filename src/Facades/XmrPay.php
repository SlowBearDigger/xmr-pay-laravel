<?php
// Expose the Laravel XMRPay facade.

namespace XmrPay\Laravel\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static string subaddressFor(int $index)
 * @method static string paymentUri(string $address, ?string $amountXmr = null, ?string $label = null)
 * @method static bool keysValid()
 * @method static ?int tipHeight()
 * @method static array verifyPayment(string $txid, string $address, array $opts = [])
 * @method static array checkOrder(int $subaddressIndex, string $expectedXmr, int $fromHeight, ?int $minConf = null)
 *
 * @see \XmrPay\Laravel\XmrPayManager
 */
class XmrPay extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \XmrPay\Laravel\XmrPayManager::class;
    }
}
