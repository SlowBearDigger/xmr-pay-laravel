# Contributing / local development

This adapter depends on [`slowbeardigger/xmr-pay`](https://github.com/SlowBearDigger/xmr-pay). Once
that package is on Packagist, `composer install` just works. To develop against a local checkout of
the engine before then, point Composer at it with a path repository:

```
composer config repositories.xmrpaylocal path ../xmr-pay-php
composer require "slowbeardigger/xmr-pay:@dev"
```

(Do not commit that change — the published `composer.json` requires `^0.1` from Packagist.)

## Tests

`tests/integration-stagenet.php` drives the `XmrPayManager` service against a live stagenet node and
verifies real on-chain payments, reusing the engine's gitignored stagenet config if present (it
skips otherwise). Run it with plain `php` (the manager is framework-agnostic, no Laravel boot needed):

```
php tests/integration-stagenet.php
```

The Laravel wiring (service provider auto-discovery, config publish, facade) follows the standard
package conventions; verify it in a real app with `composer require` + `php artisan vendor:publish`.
