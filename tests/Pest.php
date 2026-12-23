<?php

// Every test worker gets its own Modules and framework cache directories so
// parallel workers cannot scan or delete each other's fixtures and compiled
// caches (module uninstall/install tests call optimize:clear).
$workerToken = getmypid().'-'.bin2hex(random_bytes(4));
$workerModulesPath = sys_get_temp_dir().'/invoiceshelf-modules-'.$workerToken;
$workerCachePath = sys_get_temp_dir().'/invoiceshelf-cache-'.$workerToken;
@mkdir($workerModulesPath, 0777, true);
@mkdir($workerCachePath, 0777, true);
@mkdir($workerCachePath.'/views', 0777, true);

$workerEnv = [
    'MODULES_PATH' => $workerModulesPath,
    'APP_SERVICES_CACHE' => $workerCachePath.'/services.php',
    'APP_PACKAGES_CACHE' => $workerCachePath.'/packages.php',
    'APP_CONFIG_CACHE' => $workerCachePath.'/config.php',
    'APP_ROUTES_CACHE' => $workerCachePath.'/routes-v7.php',
    'APP_EVENTS_CACHE' => $workerCachePath.'/events.php',
    'VIEW_COMPILED_PATH' => $workerCachePath.'/views',
];

foreach ($workerEnv as $key => $value) {
    putenv($key.'='.$value);
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
}

register_shutdown_function(static function () use ($workerModulesPath, $workerCachePath): void {
    foreach ([$workerModulesPath, $workerCachePath] as $directory) {
        if (! is_dir($directory)) {
            continue;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $item) {
            $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }

        @rmdir($directory);
    }
});

function modules_path(string $path = ''): string
{
    $root = rtrim((string) getenv('MODULES_PATH'), '/\\');

    return $path === '' ? $root : $root.'/'.ltrim($path, '/\\');
}

use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Accounts\Models\User;
use App\Domains\Money\Models\Currency;
use App\Domains\Purchases\Models\ExpenseCategory;
use App\Domains\Purchases\Models\Supplier;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class)->in('Feature');
uses(TestCase::class, RefreshDatabase::class)->in('Unit');
uses(TestCase::class, RefreshDatabase::class)->in('Conformance');

// Module-system tests scaffold real directories under Modules/. Paratest (and
// a killed run) can leave stale or partial directories behind, which later
// tests then trip over when the framework scans Modules/. Sweep the known
// fixture directories before every test so the suite is self-cleaning.
beforeEach(function () {
    foreach (['SecureProbe', 'BundleProbe', 'BundleOther', 'AutoloadProbe', 'ReconcileTooOld', '.staging', '.backups'] as $name) {
        $path = modules_path($name);
        if (is_dir($path)) {
            File::deleteDirectory($path);
        }
    }
});

// Module-system tests scaffold, install, and remove real directories under
// Modules. Paratest isolates the database but not that shared filesystem path,
// so every filesystem-mutating module suite runs serially after the parallel
// pass to avoid one worker scanning another worker's staging directory.
uses()->group('modules', 'serial-only')->in(
    'Feature/Admin/Modules',
    'Feature/Company/Modules',
    'Feature/Marketplace',
);

// Architecture assertions parse broad namespace graphs and retain that graph
// for the life of a worker. Run them in the serial phase so an ordinary feature
// test is not handed the parser's memory footprint in the same 128 MB process.
uses()->group('architecture', 'serial-only')->in('Unit/Architecture', 'Feature/Architecture');

/** Replay a historical payment migration against its original schema. */
function withLegacyPaymentStorage(callable $run): mixed
{
    $naming = require database_path('migrations/2026_09_27_190911_rename_customer_payment_storage.php');
    $naming->down();
    try {
        return $run();
    } finally {
        $naming->up();
    }
}

function purchaseFixtures($test): void
{
    $test->seed(DatabaseSeeder::class);
    $test->user = User::where('email', 'admin@invoicer.com')->firstOrFail();
    $test->companyId = (int) $test->user->companies()->firstOrFail()->id;
    $test->currencyId = (int) Currency::where('code', 'USD')->value('id');
    CompanySetting::setSettings(['currency' => $test->currencyId], $test->companyId);
    $test->category = ExpenseCategory::create(['company_id' => $test->companyId, 'name' => 'Hosting']);
    $test->supplier = Supplier::create(['company_id' => $test->companyId, 'creator_id' => $test->user->id, 'name' => 'Acme supplier', 'currency_id' => $test->currencyId, 'payment_terms' => 30]);
    Sanctum::actingAs($test->user);
    $test->withHeaders(['company' => $test->companyId]);
}

function purchaseBillPayload($test, int $amount = 100000): array
{
    return ['supplier_id' => $test->supplier->id, 'currency_id' => $test->currencyId, 'exchange_rate' => 1, 'document_date' => '2026-09-01', 'due_date' => '2026-09-30', 'status' => 'OPEN', 'items' => [['description' => 'Hosting', 'quantity' => 1, 'price' => $amount, 'expense_category_id' => $test->category->id, 'tax_type_ids' => []]]];
}
