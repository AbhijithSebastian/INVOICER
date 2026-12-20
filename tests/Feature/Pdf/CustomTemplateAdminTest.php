<?php

use App\Domains\Accounts\Models\Company;
use App\Domains\Accounts\Models\User;
use App\Domains\Contacts\Models\Customer;
use App\Domains\Money\Models\Currency;
use App\Domains\Sales\Models\Invoice;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\patch;
use function Pest\Laravel\post;

beforeEach(function () {
    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);

    $this->owner = User::findOrFail(1);
    $this->company = $this->owner->companies()->firstOrFail();
    $this->headers = ['company' => $this->company->id];

    config(['pdf.driver' => 'dompdf']);
});

afterEach(function () {
    foreach (glob(storage_path('app/signatories*.json')) ?: [] as $file) {
        File::delete($file);
    }
    foreach (glob(storage_path('app/public/signatories/*')) ?: [] as $dir) {
        if (is_dir($dir)) {
            File::deleteDirectory($dir);
        }
    }
    foreach (['legacy_test.blade.php'] as $legacy) {
        $path = resource_path('views/app/pdf/invoice/'.$legacy);
        if (File::exists($path)) {
            File::delete($path);
        }
    }
});

test('unauthenticated callers get 401 on admin template and signatory routes', function () {
    getJson('/api/v1/admin/invoice-templates')->assertStatus(401);
    getJson('/api/v1/admin/signatories')->assertStatus(401);
});

test('a company member who is not the owner gets 403', function () {
    $member = User::factory()->create();
    $member->companies()->attach($this->company->id);

    Sanctum::actingAs($member, ['*']);

    getJson('/api/v1/admin/invoice-templates', $this->headers)->assertStatus(403);
    getJson('/api/v1/admin/signatories', $this->headers)->assertStatus(403);
});

test('custom templates are created, listed and deleted on the pdf_templates disk', function () {
    Storage::fake('pdf_templates');
    Sanctum::actingAs($this->owner, ['*']);

    $file = UploadedFile::fake()->create('design.html', 5, 'text/html');

    post('/api/v1/admin/invoice-templates', [
        'template_name' => 'Custom Design',
        'html_file' => $file,
    ], $this->headers)->assertStatus(201);

    Storage::disk('pdf_templates')->assertExists('invoice/custom_design.blade.php');

    $list = getJson('/api/v1/admin/invoice-templates', $this->headers)->assertOk()->json('templates');
    expect(array_column($list, 'name'))->toContain('custom_design')->toContain('invoice1');

    delete('/api/v1/admin/invoice-templates/custom_design', [], $this->headers)->assertOk();
    Storage::disk('pdf_templates')->assertMissing('invoice/custom_design.blade.php');
});

test('index does not emit duplicate entries when a template exists in both places', function () {
    Sanctum::actingAs($this->owner, ['*']);

    $diskPath = 'invoice/invoice2.blade.php';
    Storage::disk('pdf_templates')->put($diskPath, '<html></html>');

    try {
        $names = array_column(
            getJson('/api/v1/admin/invoice-templates', $this->headers)->assertOk()->json('templates'),
            'name'
        );

        expect(array_count_values($names)['invoice2'] ?? 0)->toBe(1);
    } finally {
        Storage::disk('pdf_templates')->delete($diskPath);
    }
});

test('built-in templates cannot be deleted and traversal names are rejected', function () {
    Sanctum::actingAs($this->owner, ['*']);

    delete('/api/v1/admin/invoice-templates/invoice1', [], $this->headers)->assertStatus(422);
    expect(File::exists(resource_path('views/app/pdf/invoice/invoice1.blade.php')))->toBeTrue();

    expect(delete('/api/v1/admin/invoice-templates/..%2Fevil', [], $this->headers)->status())->toBeIn([404, 422]);
    expect(delete('/api/v1/admin/invoice-templates/..%2Finvoice-templates', [], $this->headers)->status())->toBeIn([404, 422]);
    expect(Storage::disk('pdf_templates')->exists('invoice/evil.blade.php'))->toBeFalse();
    expect(Storage::disk('pdf_templates')->exists('invoice/invoice-templates.blade.php'))->toBeFalse();
});

test('signatories are isolated per company and legacy storage still reads', function () {
    Sanctum::actingAs($this->owner, ['*']);

    $second = Company::factory()->create(['owner_id' => $this->owner->id]);
    $this->owner->companies()->attach($second->id);

    $legacyPath = storage_path('app/signatories.json');
    File::ensureDirectoryExists(dirname($legacyPath));
    File::put($legacyPath, json_encode([['id' => 'legacy-1', 'name' => 'Legacy Signer', 'image_path' => 'signatories/x.png']]));

    $legacyList = getJson('/api/v1/admin/signatories', $this->headers)->assertOk()->json('signatories');
    expect(array_column($legacyList, 'name'))->toContain('Legacy Signer');
    expect($legacyList[0]['signature'])->toBe('signatories/x.png');

    $upload = post('/api/v1/admin/signatories', [
        'name' => 'Company One Signer',
        'signature' => UploadedFile::fake()->image('sig.png', 20, 20),
    ], $this->headers)->assertStatus(201);

    expect(File::exists(storage_path('app/signatories_'.$this->company->id.'.json')))->toBeTrue();

    $firstList = getJson('/api/v1/admin/signatories', $this->headers)->assertOk()->json('signatories');
    expect(array_column($firstList, 'name'))->toContain('Company One Signer');

    $secondList = getJson('/api/v1/admin/signatories', ['company' => $second->id])->assertOk()->json('signatories');
    expect(array_column($secondList, 'name'))->not->toContain('Company One Signer');
    expect(array_column($secondList, 'name'))->toContain('Legacy Signer');

    delete('/api/v1/admin/signatories/'.$upload->json('signatory.id'), [], $this->headers)->assertOk();
});

test('legacy custom templates in resources are reported, not deleted', function () {
    $legacy = resource_path('views/app/pdf/invoice/legacy_test.blade.php');
    File::put($legacy, '<html></html>');

    Artisan::call('pdf:templates:report');
    $output = Artisan::output();

    expect($output)->toContain('legacy_test')
        ->and(File::exists($legacy))->toBeTrue();
});

test('custom_a4 preview and PDF render with rupee and company fallbacks', function () {
    Sanctum::actingAs($this->owner, ['*']);

    $inr = Currency::firstOrCreate(
        ['code' => 'INR'],
        [
            'name' => 'Indian Rupee',
            'symbol' => '₹',
            'precision' => 2,
            'thousand_separator' => ',',
            'decimal_separator' => '.',
            'swap_currency_symbol' => false,
        ]
    );

    $customer = Customer::factory()->create([
        'company_id' => $this->company->id,
        'currency_id' => $inr->id,
    ]);

    $invoice = Invoice::factory()->hasItems(1)->create([
        'company_id' => $this->company->id,
        'customer_id' => $customer->id,
        'currency_id' => $inr->id,
        'template_name' => 'custom_a4',
    ]);

    $templateExists = Storage::disk('pdf_templates')->exists('invoice/custom_a4.blade.php');
    expect($templateExists)->toBeTrue();

    $preview = get("/invoices/pdf/{$invoice->unique_hash}?preview=true", $this->headers)->assertOk()->getContent();
    expect($preview)->toContain('Noto Sans')
        ->toContain('₹')
        ->toContain('www.jovexa.in');

    $pdf = get("/invoices/pdf/{$invoice->unique_hash}", $this->headers);
    $pdf->assertOk();
    expect($pdf->getContent())->toStartWith('%PDF-');
});

test('signatory images switch active and are cleaned up on remove and delete', function () {
    Sanctum::actingAs($this->owner, ['*']);

    $first = post('/api/v1/admin/signatories', [
        'name' => 'First Signer',
        'signature' => UploadedFile::fake()->image('sig.png', 20, 20),
        'seal' => UploadedFile::fake()->image('seal.png', 20, 20),
        'show_seal' => 1,
    ], $this->headers)->assertStatus(201);
    $firstId = $first->json('signatory.id');
    $firstSignature = storage_path('app/public/'.$first->json('signatory.signature'));
    $firstSeal = storage_path('app/public/'.$first->json('signatory.seal'));
    expect(File::exists($firstSignature))->toBeTrue()
        ->and(File::exists($firstSeal))->toBeTrue();

    $second = post('/api/v1/admin/signatories', [
        'name' => 'Second Signer',
        'signature' => UploadedFile::fake()->image('sig2.png', 20, 20),
    ], $this->headers)->assertStatus(201);
    $secondId = $second->json('signatory.id');

    $list = collect(getJson('/api/v1/admin/signatories', $this->headers)->assertOk()->json('signatories'))->keyBy('id');
    expect($list[$firstId]['enabled'])->toBeFalse()
        ->and($list[$secondId]['enabled'])->toBeTrue();

    patch('/api/v1/admin/signatories/'.$firstId, ['enabled' => 1], $this->headers)->assertOk();
    $list = collect(getJson('/api/v1/admin/signatories', $this->headers)->assertOk()->json('signatories'))->keyBy('id');
    expect($list[$firstId]['enabled'])->toBeTrue()
        ->and($list[$secondId]['enabled'])->toBeFalse();

    patch('/api/v1/admin/signatories/'.$firstId, ['remove_seal' => 1], $this->headers)->assertOk();
    expect(File::exists($firstSeal))->toBeFalse();

    $active = getJson('/api/v1/admin/signatories/active', $this->headers)->assertOk()->json('signatory');
    expect($active['id'])->toBe($firstId)
        ->and($active)->not->toHaveKey('seal');

    delete('/api/v1/admin/signatories/'.$firstId, [], $this->headers)->assertOk();
    expect(File::exists($firstSignature))->toBeFalse();

    delete('/api/v1/admin/signatories/'.$secondId, [], $this->headers)->assertOk();
    expect(json_decode(File::get(storage_path('app/signatories_'.$this->company->id.'.json')), true))->toBe([]);
});

test('built-in invoice templates render the active signature and fall back to the placeholder', function () {
    Sanctum::actingAs($this->owner, ['*']);

    $customer = Customer::factory()->create(['company_id' => $this->company->id]);
    $invoice = Invoice::factory()->hasItems(1)->create([
        'company_id' => $this->company->id,
        'customer_id' => $customer->id,
        'template_name' => 'invoice1',
    ]);

    $created = post('/api/v1/admin/signatories', [
        'name' => 'Built-in Signer',
        'signature' => UploadedFile::fake()->image('sig.png', 20, 20),
        'seal' => UploadedFile::fake()->image('seal.png', 20, 20),
        'show_seal' => 1,
    ], $this->headers)->assertStatus(201);

    $html = get("/invoices/pdf/{$invoice->unique_hash}?preview=true", $this->headers)->assertOk()->getContent();
    expect($html)->toContain('alt="Signature"')
        ->toContain('alt="Seal"')
        ->toContain('Built-in Signer');

    delete('/api/v1/admin/signatories/'.$created->json('signatory.id'), [], $this->headers)->assertOk();

    $html = get("/invoices/pdf/{$invoice->unique_hash}?preview=true", $this->headers)->assertOk()->getContent();
    expect($html)->toContain('Authorized Signatory')
        ->not->toContain('alt="Signature"')
        ->not->toContain('alt="Seal"');
});

test('the authenticated company template picker route still works', function () {
    Sanctum::actingAs($this->owner, ['*']);

    getJson('/api/v1/invoices/templates', $this->headers)
        ->assertOk()
        ->assertJsonStructure(['invoiceTemplates']);
});
