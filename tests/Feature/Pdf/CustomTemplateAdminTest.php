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
    foreach (glob(storage_path('app/signatories*.lock')) ?: [] as $file) {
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

test('custom templates are created on disk and listed with the invoice source of truth', function () {
    Storage::fake('pdf_templates');
    Storage::disk('pdf_templates')->put('invoice/original_template.blade.php', '<html></html>');
    Sanctum::actingAs($this->owner, ['*']);

    $file = UploadedFile::fake()->create('design.html', 5, 'text/html');

    post('/api/v1/admin/invoice-templates', [
        'template_name' => 'Custom Design',
        'html_file' => $file,
    ], $this->headers)->assertStatus(201);

    Storage::disk('pdf_templates')->assertExists('invoice/custom_design.blade.php');

    $list = collect(getJson('/api/v1/admin/invoice-templates', $this->headers)->assertOk()->json('templates'))->keyBy('name');
    expect($list->keys()->all())->toBe(['original_template', 'custom_design']);
    expect($list['original_template']['is_built_in'])->toBeFalse()
        ->and($list['original_template']['is_default'])->toBeTrue()
        ->and($list['custom_design']['is_built_in'])->toBeFalse()
        ->and($list['custom_design']['is_default'])->toBeFalse();

    delete('/api/v1/admin/invoice-templates/custom_design', [], $this->headers)->assertOk();
    Storage::disk('pdf_templates')->assertMissing('invoice/custom_design.blade.php');
});

test('reserved template names are refused on upload', function () {
    Storage::fake('pdf_templates');
    Sanctum::actingAs($this->owner, ['*']);

    foreach (['original_template', 'Original Template', 'invoice1', 'invoice2', 'invoice3'] as $name) {
        post('/api/v1/admin/invoice-templates', [
            'template_name' => $name,
            'html_file' => UploadedFile::fake()->create('design.html', 5, 'text/html'),
        ], $this->headers)->assertStatus(422);
    }
});

test('blade and php execution markup is refused on upload', function () {
    Storage::fake('pdf_templates');
    Sanctum::actingAs($this->owner, ['*']);

    $unsafe = [
        '<html>@php echo 1; @endphp</html>',
        '<html>@verbatim {{ x }} @endverbatim</html>',
        '<html><?php echo 1; ?></html>',
        '<html><?= 1 ?></html>',
        '<html>{{ $x }}</html>',
        '<html>{!! $x !!}</html>',
        '<html>@include("x")</html>',
        '<html>@if(true) hi @endif</html>',
        '<html>@csrf</html>',
    ];

    foreach ($unsafe as $index => $content) {
        post('/api/v1/admin/invoice-templates', [
            'template_name' => 'unsafe_'.$index,
            'html_file' => UploadedFile::fake()->createWithContent('design.html', $content),
        ], $this->headers)->assertStatus(422);
    }

    post('/api/v1/admin/invoice-templates', [
        'template_name' => 'css_only',
        'html_file' => UploadedFile::fake()->createWithContent(
            'design.html',
            '<html><head><style>@media print { .a { color: red; } } @font-face { font-family: X; } @page { size: A4; }</style></head><body>Contact billing@example.com</body></html>'
        ),
    ], $this->headers)->assertStatus(201);
});

test('index does not emit duplicate entries when a template exists in both places', function () {
    Storage::fake('pdf_templates');
    Storage::disk('pdf_templates')->put('invoice/original_template.blade.php', '<html></html>');
    Sanctum::actingAs($this->owner, ['*']);

    $names = array_column(
        getJson('/api/v1/admin/invoice-templates', $this->headers)->assertOk()->json('templates'),
        'name'
    );

    expect(array_count_values($names)['original_template'] ?? 0)->toBe(1);
});

test('built-in and reserved templates cannot be deleted and traversal names are rejected', function () {
    Sanctum::actingAs($this->owner, ['*']);

    delete('/api/v1/admin/invoice-templates/invoice1', [], $this->headers)->assertStatus(422);
    delete('/api/v1/admin/invoice-templates/original_template', [], $this->headers)->assertStatus(422);
    expect(File::exists(resource_path('views/app/pdf/invoice/invoice1.blade.php')))->toBeTrue();

    expect(delete('/api/v1/admin/invoice-templates/..%2Fevil', [], $this->headers)->status())->toBeIn([404, 422]);
    expect(delete('/api/v1/admin/invoice-templates/..%2Finvoice-templates', [], $this->headers)->status())->toBeIn([404, 422]);
    expect(Storage::disk('pdf_templates')->exists('invoice/evil.blade.php'))->toBeFalse();
    expect(Storage::disk('pdf_templates')->exists('invoice/invoice-templates.blade.php'))->toBeFalse();
});

test('signatories are isolated per company and legacy global storage is ignored', function () {
    Sanctum::actingAs($this->owner, ['*']);

    $second = Company::factory()->create(['owner_id' => $this->owner->id]);
    $this->owner->companies()->attach($second->id);

    $legacyPath = storage_path('app/signatories.json');
    File::ensureDirectoryExists(dirname($legacyPath));
    File::put($legacyPath, json_encode([['id' => 'legacy-1', 'name' => 'Legacy Signer', 'image_path' => 'signatories/x.png']]));

    $firstBefore = getJson('/api/v1/admin/signatories', $this->headers)->assertOk()->json('signatories');
    expect(array_column($firstBefore, 'name'))->not->toContain('Legacy Signer');

    $upload = post('/api/v1/admin/signatories', [
        'name' => 'Company One Signer',
        'signature' => UploadedFile::fake()->image('sig.png', 20, 20),
    ], $this->headers)->assertStatus(201);

    expect(File::exists(storage_path('app/signatories_'.$this->company->id.'.json')))->toBeTrue()
        ->and(File::exists(storage_path('app/signatories_'.$this->company->id.'.lock')))->toBeTrue();

    $firstList = getJson('/api/v1/admin/signatories', $this->headers)->assertOk()->json('signatories');
    expect(array_column($firstList, 'name'))->toContain('Company One Signer');

    $secondList = getJson('/api/v1/admin/signatories', ['company' => $second->id])->assertOk()->json('signatories');
    expect(array_column($secondList, 'name'))->not->toContain('Company One Signer')
        ->not->toContain('Legacy Signer');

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

test('invoice templates embed the company logo and fall back to the company name', function () {
    Sanctum::actingAs($this->owner, ['*']);
    Storage::fake('public');

    $this->company
        ->addMediaFromString(base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        ))
        ->usingFileName('logo.png')
        ->toMediaCollection('logo');

    $customer = Customer::factory()->create(['company_id' => $this->company->id]);

    foreach (['invoice1', 'invoice2', 'invoice3', 'custom_a4'] as $template) {
        $invoice = Invoice::factory()->hasItems(1)->create([
            'company_id' => $this->company->id,
            'customer_id' => $customer->id,
            'template_name' => $template,
        ]);

        $html = get("/invoices/pdf/{$invoice->unique_hash}?preview=true", $this->headers)
            ->assertOk()
            ->getContent();

        expect($html)->toContain('alt="Company Logo"')
            ->toContain('data:image/png;base64,');
    }
});

test('invoice templates fall back to the company name when no logo exists', function () {
    Sanctum::actingAs($this->owner, ['*']);

    $customer = Customer::factory()->create(['company_id' => $this->company->id]);

    foreach (['invoice1', 'invoice2', 'invoice3'] as $template) {
        $invoice = Invoice::factory()->hasItems(1)->create([
            'company_id' => $this->company->id,
            'customer_id' => $customer->id,
            'template_name' => $template,
        ]);

        $html = get("/invoices/pdf/{$invoice->unique_hash}?preview=true", $this->headers)
            ->assertOk()
            ->getContent();

        expect($html)->toContain(e($this->company->name))
            ->not->toContain('alt="Company Logo"');
    }

    $customInvoice = Invoice::factory()->hasItems(1)->create([
        'company_id' => $this->company->id,
        'customer_id' => $customer->id,
        'template_name' => 'custom_a4',
    ]);

    $customHtml = get("/invoices/pdf/{$customInvoice->unique_hash}?preview=true", $this->headers)
        ->assertOk()
        ->getContent();

    expect($customHtml)->toContain(e($this->company->name));
});

test('transparent png signatory uploads keep their exact bytes and alpha', function () {
    Sanctum::actingAs($this->owner, ['*']);

    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
    $signature = UploadedFile::fake()->createWithContent('transparent.png', $png);

    $created = post('/api/v1/admin/signatories', [
        'name' => 'Transparent Signer',
        'signature' => $signature,
        'show_signature' => 1,
    ], $this->headers)->assertStatus(201);

    $stored = storage_path('app/public/'.$created->json('signatory.signature'));
    expect(File::get($stored))->toBe($png);

    delete('/api/v1/admin/signatories/'.$created->json('signatory.id'), [], $this->headers)->assertOk();
});

test('an invoice keeps its chosen signatory and signature/seal toggles across create and edit', function () {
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

    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
    $first = post('/api/v1/admin/signatories', [
        'name' => 'Chosen Signer',
        'signature' => UploadedFile::fake()->createWithContent('sig.png', $png),
        'seal' => UploadedFile::fake()->createWithContent('seal.png', $png),
        'show_seal' => 1,
    ], $this->headers)->assertStatus(201);
    $firstId = $first->json('signatory.id');

    // A second uploaded signatory becomes the company active one.
    $second = post('/api/v1/admin/signatories', [
        'name' => 'Active Other Signer',
        'signature' => UploadedFile::fake()->createWithContent('sig2.png', $png),
    ], $this->headers)->assertStatus(201);
    $secondId = $second->json('signatory.id');

    $payload = Invoice::factory()->raw([
        'company_id' => $this->company->id,
        'customer_id' => $customer->id,
        'currency_id' => $inr->id,
        'exchange_rate' => 1,
        'template_name' => 'original_template',
        'taxes' => [],
        'items' => [[
            'name' => 'Mobile App',
            'quantity' => 1,
            'price' => 12000000,
            'discount_type' => 'fixed',
            'discount' => 0,
            'discount_val' => 0,
            'tax' => 0,
            'total' => 12000000,
            'taxes' => [],
        ]],
        'signatory_id' => $firstId,
        'show_signature' => 1,
        'show_seal' => 1,
    ]);

    $created = $this->postJson('/api/v1/invoices', $payload, $this->headers)->assertOk();
    $invoice = Invoice::findOrFail($created->json('data.id'));
    expect($invoice->signatory_id)->toBe($firstId)
        ->and($invoice->show_signature)->toBeTrue()
        ->and($invoice->show_seal)->toBeTrue();

    $html = get("/invoices/pdf/{$invoice->unique_hash}?preview=true", $this->headers)->assertOk()->getContent();
    expect($html)->toContain('Chosen Signer')
        ->not->toContain('Active Other Signer')
        ->toContain('alt="Signature"')
        ->toContain('alt="Seal"')
        ->toContain(base64_encode($png))
        ->toContain('₹');

    $pdf = get("/invoices/pdf/{$invoice->unique_hash}", $this->headers);
    $pdf->assertOk();
    expect($pdf->getContent())->toStartWith('%PDF-');

    // Edit: switch to the other signatory and hide the signature.
    $this->putJson("/api/v1/invoices/{$invoice->id}", array_merge($payload, [
        'signatory_id' => $secondId,
        'show_signature' => 0,
        'show_seal' => 1,
    ]), $this->headers)->assertOk();

    $invoice->refresh();
    $html = get("/invoices/pdf/{$invoice->unique_hash}?preview=true", $this->headers)->assertOk()->getContent();
    expect($html)->toContain('Active Other Signer')
        ->not->toContain('alt="Signature"');

    delete('/api/v1/admin/signatories/'.$firstId, [], $this->headers)->assertOk();
    delete('/api/v1/admin/signatories/'.$secondId, [], $this->headers)->assertOk();
});

test('the authenticated company template picker route still works', function () {
    Sanctum::actingAs($this->owner, ['*']);

    getJson('/api/v1/invoices/templates', $this->headers)
        ->assertOk()
        ->assertJsonStructure(['invoiceTemplates']);
});
