# Contributing / local development

This adapter depends on the [PHP engine](https://github.com/SlowBearDigger/xmr-pay-php).
To test a local engine checkout, use a Composer path repository in a development copy:

```
composer config repositories.xmrpaylocal path ../xmr-pay-php
composer require "slowbeardigger/xmr-pay:@dev"
```

(Do not commit that change: the published `composer.json` requires `^0.1.1`.)

## Tests

`tests/integration-stagenet.php` drives the `XmrPayManager` service against a live stagenet node and
verifies real on-chain payments, reusing the engine's gitignored stagenet config if present (it
skips otherwise). Run it with plain `php` (the manager is framework-agnostic, no Laravel boot needed):

```
php tests/integration-stagenet.php
```

The Laravel wiring (service provider auto-discovery, config publish, facade) follows the standard
package conventions; verify it in a real app with `composer require` + `php artisan vendor:publish`.
