<?php
// Check package discovery and bindings in an installed Laravel application.
$appPath = rtrim((string) getenv('XMRPAY_LARAVEL_APP'), '/');
if (!$appPath || !is_file($appPath . '/vendor/autoload.php') || !is_file($appPath . '/bootstrap/app.php')) {
    fwrite(STDERR, "Set XMRPAY_LARAVEL_APP to a Laravel application with this package installed.\n");
    exit(2);
}
require $appPath . '/vendor/autoload.php';
$app = require $appPath . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
function check($name, $value): void {
    if (!$value) throw new RuntimeException($name);
    echo "PASS $name\n";
}
check('provider auto-discovered', $app->bound(XmrPay\Laravel\XmrPayManager::class) && $app->bound('xmr-pay'));
$manager = $app->make(XmrPay\Laravel\XmrPayManager::class);
check('service alias shares the singleton', $app->make('xmr-pay') === $manager);
check('facade resolves the registered service', XmrPay\Laravel\Facades\XmrPay::getFacadeRoot() === $manager);
check('global alias resolves the registered service', XmrPay::getFacadeRoot() === $manager);
$config = $app['config']->get('xmr-pay');
check('package configuration merged', is_array($config) && is_array($config['nodes']) && is_int($config['min_confirmations']));
echo 'Laravel ' . $app->version() . '; config cached: ' . ($app->configurationIsCached() ? 'yes' : 'no') . "\n";
