<!DOCTYPE html>
<html>
<head>
    <title>@lang($invoice->isCreditNote() ? 'pdf_credit_note_label' : 'pdf_invoice_label') - {{ $invoice->invoice_number }}</title>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    @include('app.pdf.partials.fonts')
    <style type="text/css">
        @page {
            size: A4;
            margin: 18px 18px 42px 18px;
        }
        .fixed-footer {
            position: fixed;
            bottom: -28px;
            left: 0;
            right: 0;
            border-top: 1px solid #e5e7eb;
            padding-top: 8px;
        }
        body {
            font-family: 'NotoSans', 'Noto Sans', sans-serif;
            font-size: 11px;
            color: #111827;
            margin: 0;
            padding: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .muted { color: #6b7280; }
        .heading { color: #111827; font-weight: bold; }
        .divider {
            border-top: 1px solid #e5e7eb;
            margin: 18px 0;
        }
        .items-table th {
            background-color: #f3f4f6;
            color: #4b5563;
            font-size: 10px;
            font-weight: bold;
            text-align: left;
            padding: 9px 10px;
        }
        .items-table td {
            padding: 12px 10px;
            border-bottom: 1px solid #f3f4f6;
            vertical-align: top;
        }
        .totals-table td {
            padding: 4px 0;
            font-size: 11px;
        }
    </style>
</head>
<body>
    @php
        $company = $invoice->customer?->company ?? $invoice->company ?? null;
        $companyName = filled($company?->name) ? $company->name : 'JOVEXA SOFTLABS';
        $companyWebsite = filled(data_get($company, 'website')) ? data_get($company, 'website') : 'www.jovexa.in';
        $companyEmail = filled(data_get($company, 'email')) ? data_get($company, 'email') : 'info@jovexa.in';
        $companyPhone = filled(data_get($company, 'phone')) ? data_get($company, 'phone') : '+91 62822 01702';
        $bankName = filled(data_get($company, 'bank_name')) ? data_get($company, 'bank_name') : 'South Indian Bank, Choondacherry';
        $bankAccount = filled(data_get($company, 'bank_account_number')) ? data_get($company, 'bank_account_number') : '1234567890';
        $bankIfsc = filled(data_get($company, 'bank_ifsc')) ? data_get($company, 'bank_ifsc') : 'SIBC123456789';
        $logoPath = filled($logo) ? $logo : (filled($company?->logo_path) ? $company->logo_path : (file_exists(public_path('images/jovexa-logo.png')) ? public_path('images/jovexa-logo.png') : null));
        $logoSrc = \App\Platform\Pdf\Rendering\ImageUtils::logoSrc($logoPath);
        $money = fn ($amount) => str_replace("font-family: 'NotoSans', 'DejaVu Sans';", "font-family: 'NotoSans';", format_money_pdf($amount, $invoice->currency));
        $docLabel = filled($invoice->document_label)
            ? $invoice->document_label
            : __($invoice->isCreditNote() ? 'pdf_credit_note_label' : 'pdf_invoice_label');
        $customer = $invoice->customer ?? null;
        $customerName = $customer?->name ?? $invoice->customer_name ?? '';
        $customerEmail = $customer?->email ?? $invoice->customer_email ?? null;
        $customerPhone = $customer?->phone ?? $invoice->customer_phone ?? null;
        $customerTaxId = filled($invoice->customer_tax_id) ? $invoice->customer_tax_id : ($customer?->tax_id ?? null);
    @endphp
    <!-- Header -->
    <table>
        <tr>
            <td style="width: 62%; vertical-align: top;">
                <table>
                    <tr>
                        <td style="width: 44px; vertical-align: top; padding-right: 10px;">
                            @if($logoSrc)
                                <img src="{{ $logoSrc }}" alt="Company Logo" style="max-height: 36px; max-width: 40px;" />
                            @endif
                        </td>
                        <td style="vertical-align: top;">
                            <div class="heading" style="font-size: 15px; letter-spacing: 0.3px; text-transform: uppercase;">
                                {{ $companyName }}
                            </div>
                            <div class="muted" style="font-size: 10px; margin-top: 2px;">{{ $companyWebsite }}</div>
                        </td>
                    </tr>
                </table>
                @if(!empty($company_address))
                    <div class="muted" style="font-size: 10px; margin-top: 10px; line-height: 1.5;">
                        {!! $company_address !!}
                    </div>
                @endif
                <div class="muted" style="font-size: 10px; margin-top: 4px;">
                    @if(filled($invoice->sender_pan_cin))PAN/CIN: {{ $invoice->sender_pan_cin }} &nbsp;|&nbsp; @endif
                    {{ $companyEmail }} &nbsp;|&nbsp; {{ $companyPhone }}
                </div>
            </td>
            <td style="width: 38%; vertical-align: top;" class="text-right">
                <div class="heading" style="font-size: 22px; margin-bottom: 10px;">{{ $docLabel }}</div>
                <table>
                    <tr>
                        <td class="muted text-right" style="padding: 2px 12px 2px 0; font-size: 10px;">Order No.</td>
                        <td class="text-right" style="padding: 2px 0; font-size: 10px; font-weight: bold;">#{{ $invoice->invoice_number }}</td>
                    </tr>
                    @if(filled($invoice->po_number) || filled($invoice->reference_number))
                        <tr>
                            <td class="muted text-right" style="padding: 2px 12px 2px 0; font-size: 10px;">PO / Ref No.</td>
                            <td class="text-right" style="padding: 2px 0; font-size: 10px;">{{ $invoice->po_number ?: $invoice->reference_number }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td class="muted text-right" style="padding: 2px 12px 2px 0; font-size: 10px;">Invoice Date</td>
                        <td class="text-right" style="padding: 2px 0; font-size: 10px;">{{ $invoice->formattedInvoiceDate ?? $invoice->invoice_date }}</td>
                    </tr>
                    <tr>
                        <td class="muted text-right" style="padding: 2px 12px 2px 0; font-size: 10px;">Due Date</td>
                        <td class="text-right" style="padding: 2px 0; font-size: 10px;">{{ $invoice->formattedDueDate ?? $invoice->due_date }}</td>
                    </tr>
                    @foreach($invoice->sectionExtraFieldsFor('header_meta') as $extra)
                        <tr>
                            <td class="muted text-right" style="padding: 2px 12px 2px 0; font-size: 10px;">{{ $extra['label'] !== '' ? $extra['label'] : 'Extra' }}</td>
                            <td class="text-right" style="padding: 2px 0; font-size: 10px;">{{ $extra['value'] }}</td>
                        </tr>
                    @endforeach
                </table>
            </td>
        </tr>
    </table>

    <div class="divider"></div>

    @include('app.pdf.partials.credit-note-banner')

    <!-- Customer Details & Payment / Regulatory -->
    <table>
        <tr>
            <td style="width: 48%; vertical-align: top; padding-right: 16px; border-right: 1px solid #e5e7eb;">
                <div class="heading" style="font-size: 11px; margin-bottom: 8px;">Customer Details</div>
                <div style="font-size: 11px; color: #374151; font-weight: bold;">{{ $customerName }}</div>
                @if(filled($customerEmail))
                    <div class="muted" style="font-size: 10px; margin-top: 3px;">{{ $customerEmail }}</div>
                @endif
                @if(filled($customerPhone))
                    <div class="muted" style="font-size: 10px; margin-top: 3px;">{{ $customerPhone }}</div>
                @endif
                @if(filled($customerTaxId))
                    <div class="muted" style="font-size: 10px; margin-top: 3px;">GSTIN: {{ $customerTaxId }}</div>
                @endif
                @if($customer && !empty($billing_address))
                    <div class="muted" style="font-size: 10px; margin-top: 4px; line-height: 1.4;">{!! $billing_address !!}</div>
                @elseif(!$customer && filled($invoice->customer_billing_address))
                    <div class="muted" style="font-size: 10px; margin-top: 4px; line-height: 1.4;">{!! nl2br(e($invoice->customer_billing_address)) !!}</div>
                @endif
                @include('app.pdf.partials.section-extra-fields', ['document' => $invoice, 'section' => 'customer_details', 'mode' => 'lines', 'lineClass' => 'muted', ])
            </td>
            <td style="width: 52%; vertical-align: top; padding-left: 20px;">
                <div class="heading" style="font-size: 11px; margin-bottom: 8px;">Payment &amp; Regulatory</div>
                <div class="muted" style="font-size: 10px; line-height: 1.6;">
                    Bank: {{ $bankName }}<br>
                    A/C: {{ $bankAccount }}<br>
                    IFSC: {{ $bankIfsc }}
                    @if(filled($invoice->payment_method))<br>Method: {{ $invoice->payment_method }}@endif
                    @if(filled($invoice->payment_terms))<br>Terms: {{ $invoice->payment_terms }}@endif
                    @if(filled($invoice->regularity))<br>Regularity: {{ $invoice->regularity }}@endif
                    @if(filled($invoice->upi_id))<br>UPI ID: {{ $invoice->upi_id }}@endif
                    @include('app.pdf.partials.section-extra-fields', ['document' => $invoice, 'section' => 'payments_regularity', 'mode' => 'lines'])
                </div>
                @if($invoice->fields && $invoice->fields->count() > 0)
                    <table style="margin-top: 6px;">
                        @foreach($invoice->fields as $field)
                            <tr>
                                <td class="muted" style="font-size: 10px; padding: 1px 0;">
                                    {{ $field->customField->label ?? $field->customField->name ?? 'Field' }}:
                                    <span style="color: #374151;">{{ $field->defaultAnswer ?? $field->string_answer ?? '' }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </table>
                @endif
            </td>
        </tr>
    </table>

    <!-- Items Table -->
    <table class="items-table" style="margin-top: 22px;">
        <thead>
            <tr>
                <th style="width: 5%;">#</th>
                <th style="width: 39%;">Item Name</th>
                <th class="text-center" style="width: 10%;">Qty</th>
                <th class="text-right" style="width: 16%;">Unit Price</th>
                <th class="text-right" style="width: 14%;">Tax</th>
                <th class="text-right" style="width: 16%;">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $index => $item)
                <tr>
                    <td class="muted">{{ $index + 1 }}</td>
                    <td>
                        <div class="heading" style="font-size: 11px;">{{ $item->name }}</div>
                        @if(!empty($item->description))
                            <div class="muted" style="font-size: 10px; margin-top: 3px;">{{ $item->description }}</div>
                        @endif
                        @if(filled($item->hsn_sac))
                            <div class="muted" style="font-size: 9px; margin-top: 2px;">HSN/SAC: {{ $item->hsn_sac }}</div>
                        @endif
                    </td>
                    <td class="text-center">{{ $item->quantity }}</td>
                    <td class="text-right">{!! $money($item->price) !!}</td>
                    <td class="text-right">
                        @if($item->tax > 0)
                            {!! $money($item->tax) !!}
                        @else
                            <span class="muted">-</span>
                        @endif
                    </td>
                    <td class="text-right">{!! $money($item->total) !!}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    @if(method_exists($invoice, 'sectionExtraFieldsFor') && ! empty($invoice->sectionExtraFieldsFor('item_details')))
        <div class="muted" style="font-size: 10px; margin-top: 6px;">
            @include('app.pdf.partials.section-extra-fields', ['document' => $invoice, 'section' => 'item_details', 'mode' => 'lines'])
        </div>
    @endif

    <!-- Totals -->
    <table style="margin-top: 18px;">
        <tr>
            <td style="width: 54%;"></td>
            <td style="width: 46%;">
                <table class="totals-table">
                    <tr>
                        <td class="muted">Subtotal</td>
                        <td class="text-right">{!! $money($invoice->sub_total) !!}</td>
                    </tr>
                    @if($invoice->discount_val > 0)
                        <tr>
                            <td class="muted">Discount</td>
                            <td class="text-right">-{!! $money($invoice->discount_val) !!}</td>
                        </tr>
                    @endif
                    @if($invoice->taxes && $invoice->taxes->count() > 0)
                        @foreach($invoice->taxes as $tax)
                            <tr>
                                <td class="muted">{{ $tax->name }} ({{ $tax->percent }}%)</td>
                                <td class="text-right">{!! $money($tax->amount) !!}</td>
                            </tr>
                        @endforeach
                    @endif
                    <tr>
                        <td class="heading" style="font-size: 13px; padding-top: 8px;">Grand Total</td>
                        <td class="heading text-right" style="font-size: 14px; padding-top: 8px;">{!! $money($invoice->total) !!}</td>
                    </tr>
                    @include('app.pdf.partials.settlement-totals', [
                        'invoice' => $invoice,
                        'labelClass' => 'muted',
                        'valueClass' => 'text-right',
                    ])
                    @if(filled($invoice->amount_in_words))
                        <tr>
                            <td colspan="2" class="muted text-right" style="font-size: 9.5px; padding-top: 6px;">
                                Amount in Words: {{ $invoice->amount_in_words }}
                            </td>
                        </tr>
                    @endif
                    @include('app.pdf.partials.section-extra-fields', [
                        'document' => $invoice,
                        'section' => 'totals_signatory',
                        'mode' => 'tr_colspan',
                        'colspan' => 2,
                        'rowClass' => 'muted text-right',
                    ])
                </table>
            </td>
        </tr>
    </table>

    <!-- Signature & Seal -->
    @php
        $sigPath = $signatory?->signature ? storage_path('app/public/'.$signatory->signature) : null;
        $sealPath = $signatory?->seal ? storage_path('app/public/'.$signatory->seal) : null;
        $sig = \App\Platform\Pdf\Rendering\ImageUtils::toBase64Src($sigPath);
        $seal = \App\Platform\Pdf\Rendering\ImageUtils::toBase64Src($sealPath);
        $showSig = filled($signatory) && $signatory->showSignature;
        $showSeal = filled($signatory) && $signatory->showSeal;
        $sigDisplayName = filled($invoice->signatory_name) ? $invoice->signatory_name : ($signatory?->name ?? null);
        $sigDisplayDesignation = filled($invoice->signatory_designation) ? $invoice->signatory_designation : ($signatory?->designation ?? null);
    @endphp
    <table style="margin-top: 36px;">
        <tr>
            <td style="width: 58%; vertical-align: top;">
                <div class="heading" style="font-size: 11px; margin-bottom: 4px;">Terms &amp; Conditions</div>
                <div class="muted" style="font-size: 10px; line-height: 1.5;">
                    @if(!empty($invoice->notes))
                        {!! nl2br(e($invoice->notes)) !!}
                    @else
                        Thank you for doing business with us. Have a good day!
                    @endif
                    @if(filled($invoice->validity_note))
                        <div style="margin-top: 4px;">Validity / Payment Note: {{ $invoice->validity_note }}</div>
                    @endif
                    @include('app.pdf.partials.section-extra-fields', ['document' => $invoice, 'section' => 'terms_footer', 'mode' => 'lines'])
                </div>
            </td>
            <td style="width: 42%; vertical-align: bottom;" class="text-right">
                @if($showSig || $showSeal)
                    <table>
                        <tr>
                            <td style="vertical-align: bottom; text-align: center; width: 70%;">
                                @if($showSig && $sig)
                                    <img src="{{ $sig }}" alt="Signature" style="max-height: 56px; max-width: 100%;" />
                                @else
                                    <div style="border-top: 1px solid #d1d5db; padding-top: 4px; height: 56px;"></div>
                                @endif
                            </td>
                            <td style="vertical-align: bottom; text-align: center; width: 30%;">
                                @if($showSeal && $seal)
                                    <img src="{{ $seal }}" alt="Seal" style="max-height: 56px; max-width: 100%;" />
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td colspan="2" style="vertical-align: top; text-align: center; padding-top: 6px; border-top: 1px solid #d1d5db; min-width: 180px;" class="muted">
                                @if(filled($sigDisplayName))
                                    {{ $sigDisplayName }}
                                    @if(filled($sigDisplayDesignation))
                                        &nbsp;/&nbsp; {{ $sigDisplayDesignation }}
                                    @endif
                                @else
                                    Authorized Signatory
                                @endif
                            </td>
                        </tr>
                    </table>
                @else
                    <div style="border-top: 1px solid #d1d5db; padding-top: 6px; display: inline-block; min-width: 180px; text-align: center;" class="muted">
                        @if(filled($sigDisplayName))
                            {{ $sigDisplayName }}@if(filled($sigDisplayDesignation)) / {{ $sigDisplayDesignation }}@endif
                        @else
                            Authorized Signatory
                        @endif
                    </div>
                @endif
            </td>
        </tr>
    </table>

    <!-- Fixed Footer -->
    <div class="fixed-footer">
        <table>
            <tr>
                <td class="muted" style="font-size: 9.5px;">
                    {{ $companyName }} &nbsp;&bull;&nbsp; {{ $companyWebsite }} &nbsp;&bull;&nbsp; {{ $companyEmail }} &nbsp;&bull;&nbsp; {{ $companyPhone }}
                    @if(filled($invoice->footer_registration)) &nbsp;&bull;&nbsp; {{ $invoice->footer_registration }}@endif
                </td>
                <td class="muted text-right" style="font-size: 9.5px;">
                    Page 1 of 1
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
