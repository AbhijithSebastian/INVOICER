<?php

namespace Database\Seeders;

use App\Domains\Accounts\Models\Company;
use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Accounts\Models\User;
use App\Domains\Catalog\Models\Item;
use App\Domains\Contacts\Models\Customer;
use App\Domains\Metadata\Models\CustomField;
use App\Domains\Money\Models\Currency;
use App\Domains\Receivables\Application\PaymentAllocationService;
use App\Domains\Receivables\Models\Payment;
use App\Domains\Sales\Application\SerialNumberService;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use App\Domains\Taxation\Models\Tax;
use App\Domains\Taxation\Models\TaxType;
use App\Support\PublicToken;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class JovexaDemoSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::where('name', 'Jovexa Softlabs')->first()
            ?? User::where('email', 'admin@invoicer.com')->first()?->companies()->orderBy('companies.id')->first();

        if (! $company) {
            $this->command?->error('No target company found. Run DatabaseSeeder first.');

            return;
        }

        // 1. Company Profile & Branding
        $company->update(['name' => 'Jovexa Softlabs']);

        $inr = Currency::where('code', 'INR')->first();
        if ($inr) {
            CompanySetting::setSettings([
                'currency' => (string) $inr->id,
                'invoice_footer_text' => "Backed by St. Joseph's College of Engineering and Technology (SJCET), Palai",
            ], $company->id);
        }

        $addressData = [
            'address_street_1' => 'SJCET Campus, Choondacherry',
            'city' => 'Palai, Kottayam',
            'state' => 'Kerala',
            'zip' => '686579',
        ];

        if ($company->address) {
            $company->address->update($addressData);
        } else {
            $company->address()->create($addressData);
        }

        // 2. Tax Type: GST (18%)
        $gst = TaxType::firstOrCreate(
            ['company_id' => $company->id, 'name' => 'GST'],
            ['percent' => 18, 'description' => 'Goods and Services Tax (18%)']
        );

        // 3. Custom Fields (Invoices)
        $customFieldDefs = [
            ['name' => 'GSTIN', 'label' => 'GSTIN', 'slug' => 'gstin', 'type' => 'Input'],
            ['name' => 'PO Number', 'label' => 'PO Number', 'slug' => 'po_number', 'type' => 'Input'],
            ['name' => 'Project Code', 'label' => 'Project Code', 'slug' => 'project_code', 'type' => 'Input'],
            ['name' => 'E-Way Bill / Ref No.', 'label' => 'E-Way Bill / Ref No.', 'slug' => 'eway_bill_ref_no', 'type' => 'Input'],
        ];

        $customFields = [];
        foreach ($customFieldDefs as $order => $def) {
            $customFields[$def['slug']] = CustomField::firstOrCreate(
                [
                    'company_id' => $company->id,
                    'model_type' => 'Invoice',
                    'slug' => $def['slug'],
                ],
                [
                    'name' => $def['name'],
                    'label' => $def['label'],
                    'type' => $def['type'],
                    'order' => $order + 1,
                    'is_required' => false,
                ]
            );
        }

        // 4. Customers (5 realistic IT/institutional clients in Kerala)
        $customerData = [
            [
                'name' => "St. Joseph's College of Engineering and Technology (SJCET), Palai",
                'email' => 'accounts@sjcetpalai.ac.in',
                'phone' => '+91 4822 239700',
            ],
            [
                'name' => 'Mar Augusthinose College, Ramapuram',
                'email' => 'principal@mac.edu.in',
                'phone' => '+91 4822 261444',
            ],
            [
                'name' => 'Diocese Parish Management Trust (EDAYAN Client)',
                'email' => 'finance@edayanparish.org',
                'phone' => '+91 4822 212345',
            ],
            [
                'name' => 'Malabar Retail & Logistics Pvt Ltd, Kochi',
                'email' => 'billing@malabarlogistics.in',
                'phone' => '+91 484 2356789',
            ],
            [
                'name' => 'Kottayam Healthcare Diagnostics LLP',
                'email' => 'accounts@kottayamdiagnostics.in',
                'phone' => '+91 481 2564321',
            ],
        ];

        $customers = [];
        foreach ($customerData as $c) {
            $customers[] = Customer::firstOrCreate(
                ['company_id' => $company->id, 'email' => $c['email']],
                [
                    'name' => $c['name'],
                    'phone' => $c['phone'],
                    'currency_id' => $inr?->id ?? $company->currency_id,
                ]
            );
        }

        // 5. Items / Software Services Catalog (6 items in INR, stored in paise)
        $itemData = [
            ['name' => 'REEVE University ERP License (Annual)', 'price' => 18000000, 'description' => 'Annual campus ERP license including Academics & HRMS Payroll modules'],
            ['name' => 'Custom Mobile App Development (iOS & Android)', 'price' => 12000000, 'description' => 'Cross-platform mobile application development and store deployment'],
            ['name' => 'EDAYAN Parish & Family Management Portal Setup', 'price' => 6500000, 'description' => 'Parish directory, family registry, and accounting portal setup'],
            ['name' => 'Web Application UI/UX Design System (Figma)', 'price' => 4500000, 'description' => 'Complete design tokens, component library, and responsive screens'],
            ['name' => 'Cloud Server Deployment & Docker Maintenance (Monthly)', 'price' => 1800000, 'description' => 'Managed Docker stack, SSL, backups, and uptime monitoring'],
            ['name' => 'Custom Software Support & AMC (Annual)', 'price' => 3500000, 'description' => 'Annual maintenance contract with priority SLA support'],
        ];

        $items = [];
        foreach ($itemData as $it) {
            $items[] = Item::firstOrCreate(
                ['company_id' => $company->id, 'name' => $it['name']],
                [
                    'price' => $it['price'],
                    'description' => $it['description'],
                ]
            );
        }

        // 6. Invoices (7 invoices across Paid, Sent, Partially Paid, Draft, Overdue)
        $now = Carbon::now();
        $invoiceSpecs = [
            [
                'number' => 'JVX-2026-001',
                'customer' => $customers[0],
                'status' => Invoice::STATUS_COMPLETED,
                'paid_status' => Invoice::STATUS_PAID,
                'date' => $now->copy()->subDays(75),
                'due_date' => $now->copy()->subDays(60),
                'items' => [[$items[0], 1, 'REEVE ERP Academics & HRMS Payroll module deployment']],
                'custom' => ['gstin' => '32AAATS1234A1Z5', 'po_number' => 'SJCET/PO/2026/014', 'project_code' => 'PRJ-REEVE-01', 'eway_bill_ref_no' => 'EWB-3210045891'],
                'paid_ratio' => 1.0,
            ],
            [
                'number' => 'JVX-2026-002',
                'customer' => $customers[1],
                'status' => Invoice::STATUS_COMPLETED,
                'paid_status' => Invoice::STATUS_PAID,
                'date' => $now->copy()->subDays(55),
                'due_date' => $now->copy()->subDays(40),
                'items' => [[$items[2], 1, 'Campus & Parish portal setup'], [$items[5], 1, 'Annual AMC support']],
                'custom' => ['gstin' => '32AABCM5678B1Z2', 'po_number' => 'MAC/PO/2026/088', 'project_code' => 'PRJ-MAC-02', 'eway_bill_ref_no' => 'EWB-3210045990'],
                'paid_ratio' => 1.0,
            ],
            [
                'number' => 'JVX-2026-003',
                'customer' => $customers[2],
                'status' => Invoice::STATUS_SENT,
                'paid_status' => Invoice::STATUS_PARTIALLY_PAID,
                'date' => $now->copy()->subDays(35),
                'due_date' => $now->copy()->subDays(20),
                'items' => [[$items[2], 1, 'EDAYAN Parish & Family Management Portal Setup']],
                'custom' => ['gstin' => '32AAATE9012C1Z8', 'po_number' => 'EDAYAN/2026/09', 'project_code' => 'PRJ-EDAYAN-03', 'eway_bill_ref_no' => 'EWB-3210046102'],
                'paid_ratio' => 0.5,
            ],
            [
                'number' => 'JVX-2026-004',
                'customer' => $customers[3],
                'status' => Invoice::STATUS_SENT,
                'paid_status' => Invoice::STATUS_UNPAID,
                'date' => $now->copy()->subDays(25),
                'due_date' => $now->copy()->subDays(5),
                'items' => [[$items[1], 1, 'iOS & Android logistics tracking app'], [$items[3], 1, 'UI/UX design tokens & Figma system']],
                'custom' => ['gstin' => '32AABCM3456D1Z1', 'po_number' => 'MRL/KOCHI/402', 'project_code' => 'PRJ-MRL-04', 'eway_bill_ref_no' => 'EWB-3210046250'],
                'paid_ratio' => 0.0,
            ],
            [
                'number' => 'JVX-2026-005',
                'customer' => $customers[4],
                'status' => Invoice::STATUS_SENT,
                'paid_status' => Invoice::STATUS_UNPAID,
                'date' => $now->copy()->subDays(12),
                'due_date' => $now->copy()->addDays(18),
                'items' => [[$items[4], 2, 'Cloud Server Deployment & Docker Maintenance (2 months)']],
                'custom' => [],
                'paid_ratio' => 0.0,
            ],
            [
                'number' => 'JVX-2026-006',
                'customer' => $customers[0],
                'status' => Invoice::STATUS_DRAFT,
                'paid_status' => Invoice::STATUS_UNPAID,
                'date' => $now->copy()->subDays(3),
                'due_date' => $now->copy()->addDays(27),
                'items' => [[$items[3], 1, 'UI/UX design tokens for student portal'], [$items[4], 1, 'Docker hosting setup']],
                'custom' => [],
                'paid_ratio' => 0.0,
            ],
            [
                'number' => 'JVX-2026-007',
                'customer' => $customers[3],
                'status' => Invoice::STATUS_SENT,
                'paid_status' => Invoice::STATUS_PARTIALLY_PAID,
                'date' => $now->copy()->subDays(18),
                'due_date' => $now->copy()->addDays(12),
                'items' => [[$items[5], 1, 'Custom Software Support & AMC (Annual)']],
                'custom' => [],
                'paid_ratio' => 0.4,
            ],
        ];

        $createdInvoices = 0;
        $createdPayments = 0;
        $currencyId = $inr?->id ?? $company->currency_id;
        $creatorId = $company->owner_id;

        foreach ($invoiceSpecs as $index => $spec) {
            if (Invoice::where('company_id', $company->id)->where('invoice_number', $spec['number'])->exists()) {
                continue;
            }

            $subTotal = 0;
            foreach ($spec['items'] as [$item, $qty, $desc]) {
                $subTotal += $item->price * $qty;
            }
            $taxAmount = (int) round($subTotal * 0.18);
            $total = $subTotal + $taxAmount;
            $paidAmount = (int) round($total * $spec['paid_ratio']);

            $invoice = Invoice::create([
                'company_id' => $company->id,
                'customer_id' => $spec['customer']->id,
                'invoice_number' => $spec['number'],
                'reference_number' => 'REF-'.$spec['number'],
                'invoice_date' => $spec['date']->format('Y-m-d'),
                'due_date' => $spec['due_date']->format('Y-m-d'),
                'status' => $spec['status'],
                'paid_status' => $spec['paid_status'],
                'type' => Invoice::TYPE_INVOICE,
                'sub_total' => $subTotal,
                'tax' => $taxAmount,
                'total' => $total,
                'due_amount' => $total,
                'discount' => 0,
                'discount_type' => 'fixed',
                'discount_val' => 0,
                'tax_per_item' => 'NO',
                'tax_included' => false,
                'discount_per_item' => 'NO',
                'sent' => $spec['status'] !== Invoice::STATUS_DRAFT,
                'viewed' => false,
                'overdue' => $spec['due_date']->isPast() && $spec['paid_ratio'] < 1.0 && $spec['status'] !== Invoice::STATUS_DRAFT,
                'notes' => 'Jovexa Softlabs — Backed by SJCET, Palai. Thank you for your business.',
                'unique_hash' => PublicToken::make(),
                'template_name' => 'original_template',
                'currency_id' => $currencyId,
                'exchange_rate' => 1,
                'base_sub_total' => $subTotal,
                'base_tax' => $taxAmount,
                'base_total' => $total,
                'base_due_amount' => $total,
                'base_discount_val' => 0,
                'creator_id' => $creatorId,
            ]);

            $serial = (new SerialNumberService)
                ->setModel($invoice)
                ->setCompany($invoice->company_id)
                ->setCustomer($invoice->customer_id)
                ->setSequenceScope(['type' => Invoice::TYPE_INVOICE])
                ->setNextNumbers();

            $invoice->sequence_number = $serial->nextSequenceNumber;
            $invoice->customer_sequence_number = $serial->nextCustomerSequenceNumber;
            $invoice->saveQuietly();
            $createdInvoices++;

            foreach ($spec['items'] as [$item, $qty, $desc]) {
                InvoiceItem::create([
                    'company_id' => $company->id,
                    'invoice_id' => $invoice->id,
                    'item_id' => $item->id,
                    'name' => $item->name,
                    'description' => $desc,
                    'quantity' => $qty,
                    'price' => $item->price,
                    'total' => $item->price * $qty,
                    'discount' => 0,
                    'discount_type' => 'fixed',
                    'discount_val' => 0,
                    'tax' => (int) round($item->price * $qty * 0.18),
                    'exchange_rate' => 1,
                    'base_price' => $item->price,
                    'base_total' => $item->price * $qty,
                    'base_discount_val' => 0,
                    'base_tax' => (int) round($item->price * $qty * 0.18),
                ]);
            }

            Tax::create([
                'company_id' => $company->id,
                'invoice_id' => $invoice->id,
                'tax_type_id' => $gst->id,
                'name' => $gst->name,
                'percent' => $gst->percent,
                'amount' => $taxAmount,
                'base_amount' => $taxAmount,
            ]);

            foreach ($spec['custom'] as $slug => $val) {
                if (isset($customFields[$slug])) {
                    $invoice->fields()->create([
                        'company_id' => $company->id,
                        'custom_field_id' => $customFields[$slug]->id,
                        'type' => 'Input',
                        'string_answer' => $val,
                    ]);
                }
            }

            if ($paidAmount > 0) {
                $payment = Payment::withoutEvents(fn () => Payment::create([
                    'company_id' => $company->id,
                    'customer_id' => $spec['customer']->id,
                    'payment_number' => 'PAY-2026-00'.($index + 1),
                    'payment_date' => $spec['date']->copy()->addDays(5)->format('Y-m-d'),
                    'amount' => $paidAmount,
                    'currency_id' => $currencyId,
                    'exchange_rate' => 1,
                    'base_amount' => $paidAmount,
                    'notes' => 'Payment received for '.$spec['number'].' — Jovexa Softlabs',
                    'unique_hash' => PublicToken::make(),
                    'creator_id' => $creatorId,
                ]));

                $paymentSerial = (new SerialNumberService)
                    ->setModel($payment)
                    ->setCompany($payment->company_id)
                    ->setCustomer($payment->customer_id)
                    ->setNextNumbers();

                $payment->sequence_number = $paymentSerial->nextSequenceNumber;
                $payment->customer_sequence_number = $paymentSerial->nextCustomerSequenceNumber;
                Payment::withoutEvents(fn () => $payment->save());

                app(PaymentAllocationService::class)->replace($payment, [[
                    'invoice_id' => $invoice->id,
                    'amount' => $paidAmount,
                ]]);

                $createdPayments++;
            }
        }

        $this->command?->info('JovexaDemoSeeder complete: Customers='.count($customers).', Items='.count($items).", Invoices={$createdInvoices}, Payments={$createdPayments}");
    }
}
