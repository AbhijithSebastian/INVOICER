<?php

use App\Domains\Accounts\Models\User;
use App\Domains\Contacts\Models\Customer;
use App\Domains\Sales\Models\Estimate;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\RecurringInvoice;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\get;
use function Pest\Laravel\postJson;

beforeEach(function (): void {
    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);

    $this->owner = User::findOrFail(1);
    $this->company = $this->owner->companies()->firstOrFail();
    $this->headers = ['company' => $this->company->id];

    Sanctum::actingAs($this->owner, ['*']);
});

test('walk-in invoice stores inline customer fields without creating a customer record and rejects empty customer details', function (): void {
    $customerCountBefore = Customer::query()->count();

    postJson('/api/v1/invoices', [
        'invoice_date' => '2026-12-22',
        'due_date' => '2026-12-29',
        'invoice_number' => 'WALK-EMPTY-001',
        'customer_id' => null,
        'is_walk_in' => true,
        'customer_name' => '',
        'discount' => 0,
        'discount_val' => 0,
        'sub_total' => 10000,
        'total' => 10000,
        'tax' => 0,
        'template_name' => 'original_template',
        'items' => [
            ['name' => 'Walk-in Service', 'discount_type' => 'fixed', 'quantity' => 1, 'price' => 10000, 'discount' => 0, 'discount_val' => 0, 'tax' => 0, 'total' => 10000],
        ],
    ], $this->headers)->assertStatus(422);

    $response = postJson('/api/v1/invoices', [
        'invoice_date' => '2026-12-22',
        'due_date' => '2026-12-29',
        'invoice_number' => 'WALK-001',
        'customer_id' => null,
        'is_walk_in' => true,
        'customer_name' => 'Walk-In Guest',
        'customer_email' => 'guest@example.com',
        'customer_phone' => '+91 9876543210',
        'customer_billing_address' => '12 MG Road, Kochi',
        'customer_tax_id' => '32ABCDE1234F1Z5',
        'payment_method' => 'UPI',
        'payment_terms' => 'Due on Receipt',
        'regularity' => 'One-time',
        'sender_pan_cin' => 'AABCJ9999K',
        'document_label' => 'Tax Invoice',
        'po_number' => 'PO-2026-77',
        'upi_id' => 'jovexa@okaxis',
        'amount_in_words' => 'One Hundred Rupees Only',
        'signatory_name' => 'Jane Doe',
        'signatory_designation' => 'Director',
        'validity_note' => 'Valid for 15 days',
        'footer_registration' => 'CIN: U72900KL2026PTC000001',
        'section_extra_fields' => [
            'header_meta' => [['label' => 'Branch Code', 'value' => 'KOC-01']],
            'customer_details' => [['label' => 'Contact Desk', 'value' => 'Front Office']],
            'payments_regularity' => [['label' => 'SWIFT Code', 'value' => 'SIBCINBB001']],
            'item_details' => [['label' => 'Project Ref', 'value' => 'PRJ-88']],
            'totals_signatory' => [['label' => 'Rounding Note', 'value' => 'Nearest Rupee']],
            'terms_footer' => [['label' => 'Jurisdiction', 'value' => 'Palai Courts']],
            'unknown_section' => [['label' => 'ShouldDrop', 'value' => 'Ignored']],
        ],
        'discount' => 0,
        'discount_val' => 0,
        'sub_total' => 10000,
        'total' => 10000,
        'tax' => 0,
        'template_name' => 'original_template',
        'items' => [
            ['name' => 'Consultation', 'hsn_sac' => '998314', 'discount_type' => 'fixed', 'quantity' => 1, 'price' => 10000, 'discount' => 0, 'discount_val' => 0, 'tax' => 0, 'total' => 10000],
        ],
    ], $this->headers)->assertStatus(200)->json('data');

    expect(Customer::query()->count())->toBe($customerCountBefore);
    expect($response['customer_id'])->toBeNull()
        ->and($response['is_walk_in'])->toBeTrue()
        ->and($response['customer_name'])->toBe('Walk-In Guest')
        ->and($response['payment_method'])->toBe('UPI')
        ->and($response['regularity'])->toBe('One-time')
        ->and($response['items'][0]['hsn_sac'])->toBe('998314')
        ->and($response['section_extra_fields'])->not->toHaveKey('unknown_section');

    $invoice = Invoice::findOrFail($response['id']);

    foreach (['invoice1', 'invoice2', 'invoice3', 'custom_a4', 'original_template'] as $template) {
        $invoice->update(['template_name' => $template]);

        $html = get("/invoices/pdf/{$invoice->unique_hash}?preview=true", $this->headers)
            ->assertOk()
            ->getContent();

        expect($html)
            ->toContain('Walk-In Guest')
            ->toContain('AABCJ9999K')
            ->toContain('Tax Invoice')
            ->toContain('PO-2026-77')
            ->toContain('32ABCDE1234F1Z5')
            ->toContain('jovexa@okaxis')
            ->toContain('998314')
            ->toContain('One Hundred Rupees Only')
            ->toContain('Jane Doe')
            ->toContain('Director')
            ->toContain('Valid for 15 days')
            ->toContain('CIN: U72900KL2026PTC000001')
            ->toContain('KOC-01')
            ->toContain('Front Office')
            ->toContain('SIBCINBB001')
            ->toContain('PRJ-88')
            ->toContain('Nearest Rupee')
            ->toContain('Palai Courts');
    }
});

test('estimate and recurring invoice persist payment, regularity, signatory toggles, and walk-in customer fields', function (): void {
    $estimate = postJson('/api/v1/estimates', [
        'estimate_date' => '2026-12-22',
        'expiry_date' => '2026-12-30',
        'estimate_number' => 'EST-WALK-001',
        'customer_id' => null,
        'is_walk_in' => true,
        'customer_name' => 'Walk-In Prospect',
        'payment_method' => 'Bank Transfer',
        'payment_terms' => 'Net 15',
        'regularity' => 'Monthly',
        'signatory_id' => 'sig-test-1',
        'show_signature' => false,
        'show_seal' => true,
        'amount_in_words' => 'Five Hundred Rupees Only',
        'section_extra_fields' => [
            'header_meta' => [['label' => 'Quote Ref', 'value' => 'QT-2026']],
            'terms_footer' => [['label' => 'Lead Time', 'value' => '5 Days']],
        ],
        'discount' => 0,
        'discount_val' => 0,
        'sub_total' => 50000,
        'total' => 50000,
        'tax' => 0,
        'template_name' => 'estimate1',
        'items' => [
            ['name' => 'Audit', 'hsn_sac' => '998221', 'discount_type' => 'fixed', 'quantity' => 1, 'price' => 50000, 'discount' => 0, 'discount_val' => 0, 'tax' => 0, 'total' => 50000],
        ],
    ], $this->headers)->assertStatus(201)->json('data');

    expect($estimate['signatory_id'])->toBe('sig-test-1')
        ->and($estimate['show_signature'])->toBeFalse()
        ->and($estimate['show_seal'])->toBeTrue()
        ->and($estimate['regularity'])->toBe('Monthly')
        ->and($estimate['section_extra_fields']['header_meta'][0]['value'])->toBe('QT-2026');

    $estimateModel = Estimate::findOrFail($estimate['id']);
    $estimateHtml = get("/estimates/pdf/{$estimateModel->unique_hash}?preview=true", $this->headers)
        ->assertOk()
        ->getContent();
    expect($estimateHtml)->toContain('Walk-In Prospect')->toContain('998221')->toContain('Five Hundred Rupees Only')->toContain('QT-2026')->toContain('5 Days');

    $recurring = postJson('/api/v1/recurring-invoices', [
        'starts_at' => '2026-12-22',
        'frequency' => '0 0 1 * *',
        'status' => RecurringInvoice::ACTIVE,
        'limit_by' => RecurringInvoice::NONE,
        'send_automatically' => false,
        'customer_id' => null,
        'is_walk_in' => true,
        'customer_name' => 'Recurring Walk-In',
        'payment_method' => 'Auto Debit',
        'payment_terms' => 'Net 7',
        'regularity' => 'Monthly',
        'signatory_id' => 'sig-test-2',
        'show_signature' => true,
        'show_seal' => false,
        'section_extra_fields' => [
            'payments_regularity' => [['label' => 'Mandate', 'value' => 'NACH-90']],
        ],
        'discount' => 0,
        'discount_val' => 0,
        'sub_total' => 25000,
        'total' => 25000,
        'tax' => 0,
        'template_name' => 'original_template',
        'items' => [
            ['name' => 'Retainer', 'hsn_sac' => '998313', 'discount_type' => 'fixed', 'quantity' => 1, 'price' => 25000, 'discount' => 0, 'discount_val' => 0, 'tax' => 0, 'total' => 25000],
        ],
    ], $this->headers)->assertStatus(201)->json('data');

    expect($recurring['is_walk_in'])->toBeTrue()
        ->and($recurring['customer_name'])->toBe('Recurring Walk-In')
        ->and($recurring['payment_method'])->toBe('Auto Debit')
        ->and($recurring['regularity'])->toBe('Monthly')
        ->and($recurring['signatory_id'])->toBe('sig-test-2')
        ->and($recurring['show_signature'])->toBeTrue()
        ->and($recurring['show_seal'])->toBeFalse()
        ->and($recurring['section_extra_fields']['payments_regularity'][0]['value'])->toBe('NACH-90');
});

test('documents reject a currency_id that does not exist', function (): void {
    postJson('/api/v1/invoices', [
        'invoice_date' => '2026-12-22',
        'due_date' => '2026-12-29',
        'customer_id' => 1,
        'currency_id' => 999999,
        'template_name' => 'original_template',
        'items' => [],
    ], $this->headers)->assertStatus(422)->assertJsonValidationErrors('currency_id');
});

test('documents reject is_walk_in false when customer_id is empty', function (): void {
    postJson('/api/v1/invoices', [
        'invoice_date' => '2026-12-22',
        'due_date' => '2026-12-29',
        'customer_id' => null,
        'is_walk_in' => false,
        'customer_name' => 'Not A Walk-In',
        'template_name' => 'original_template',
        'items' => [],
    ], $this->headers)->assertStatus(422)->assertJsonValidationErrors('customer_id');

    postJson('/api/v1/estimates', [
        'estimate_date' => '2026-12-22',
        'expiry_date' => '2026-12-29',
        'customer_id' => null,
        'is_walk_in' => false,
        'customer_name' => 'Not A Walk-In',
        'template_name' => 'estimate1',
        'items' => [],
    ], $this->headers)->assertStatus(422)->assertJsonValidationErrors('customer_id');
});
