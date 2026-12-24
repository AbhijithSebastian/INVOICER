<!DOCTYPE html>
<html>
<head>
    <title>@lang($invoice->isCreditNote() ? 'pdf_credit_note_label' : 'pdf_invoice_label') - {{ $invoice->invoice_number }}</title>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    @include("app.pdf.partials.fonts")
    <style type="text/css">
        @unless (request()->has('preview'))
            @font-face {
                font-family: 'Inter';
                font-style: normal;
                font-weight: 400;
                src: url("{{ resource_path('static/fonts/Inter-Regular.ttf') }}") format('truetype');
            }
            @font-face {
                font-family: 'Inter';
                font-style: normal;
                font-weight: 600;
                src: url("{{ resource_path('static/fonts/Inter-SemiBold.ttf') }}") format('truetype');
            }
            @font-face {
                font-family: 'Inter';
                font-style: normal;
                font-weight: 700;
                src: url("{{ resource_path('static/fonts/Inter-Bold.ttf') }}") format('truetype');
            }
        @else
            @font-face {
                font-family: 'Inter';
                font-style: normal;
                font-weight: 400;
                src: url("/fonts/Inter-Regular.ttf") format('truetype');
            }
            @font-face {
                font-family: 'Inter';
                font-style: normal;
                font-weight: 600;
                src: url("/fonts/Inter-SemiBold.ttf") format('truetype');
            }
            @font-face {
                font-family: 'Inter';
                font-style: normal;
                font-weight: 700;
                src: url("/fonts/Inter-Bold.ttf") format('truetype');
            }
        @endunless

        @page {
            size: A4;
            margin: 0;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            background-color: #ffffff;
        }

        body {
            font-family: 'Inter', 'NotoSans', 'DejaVu Sans', Arial, sans-serif;
            color: #11181c;
            font-size: 10pt;
            font-weight: 400;
            line-height: 1.33;
            -webkit-font-smoothing: antialiased;
        }

        table {
            border-collapse: collapse;
        }

        table,
        th,
        td {
            box-sizing: border-box;
        }

        .text-left {
            text-align: left;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .invoice-page {
            position: relative;
            width: 595pt;
            margin: 0;
            padding: 30pt 32pt 120pt 30pt;
            background-color: #ffffff;
        }

        .invoice-page.preview {
            width: 793px;
            min-height: 1122px;
            margin: 0 auto;
            overflow: hidden;
        }

        /* Header */
        .header-top {
            width: 531pt;
            table-layout: fixed;
            border-collapse: collapse;
        }

        .header-row-top > td {
            vertical-align: top;
            padding: 0 0 10pt 0;
        }

        .header-row-bottom > td {
            vertical-align: bottom;
            padding: 0;
        }

        .company-block {
            width: 280pt;
        }

        .company-logo-row {
            width: 100%;
            border-collapse: collapse;
        }

        .company-logo-cell {
            width: 47pt;
            vertical-align: middle;
            padding: 0 10pt 0 0;
        }

        .company-text-cell {
            vertical-align: middle;
            padding: 0;
        }

        .company-logo {
            width: 37pt;
            height: 37pt;
        }

        .company-logo img {
            width: 37pt;
            height: 37pt;
            object-fit: contain;
            display: block;
        }

        .company-name {
            font-size: 16pt;
            font-weight: 600;
            line-height: 19pt;
            color: #101011;
            text-transform: uppercase;
        }

        .company-website {
            font-size: 10pt;
            font-weight: 400;
            line-height: 1.33;
            color: #4f4f4f;
            margin-top: 5pt;
        }

        .company-address {
            font-size: 10pt;
            font-weight: 400;
            color: #7e868c;
            line-height: 1.33;
        }

        .company-address h3,
        .company-address p {
            margin: 0;
            font-size: 10pt;
            font-weight: 400;
            line-height: 1.33;
        }

        .company-address h3 {
            display: none;
        }

        .company-contact-line {
            margin-top: 4pt;
            font-size: 10pt;
            font-weight: 400;
            color: #7e868c;
            line-height: 1.33;
            white-space: nowrap;
        }

        .invoice-title {
            font-size: 22pt;
            font-weight: 700;
            line-height: 1.33;
            color: #11181c;
            text-align: right;
        }

        .meta-table {
            border-collapse: collapse;
            margin-left: auto;
            font-size: 10pt;
            font-weight: 400;
        }

        .meta-table td {
            padding: 2pt 0;
            vertical-align: top;
            line-height: 1.33;
        }

        .meta-table td.meta-label {
            color: #7e868c;
            text-align: left;
            padding-right: 34pt;
        }

        .meta-value {
            color: #11181c;
            text-align: left;
        }

        .divider-h {
            border: 0;
            border-top: 1pt solid #f1f3f5;
            margin: 30pt 0;
            width: 531pt;
        }

        /* Customer & Payment */
        .customer-table {
            width: 531pt;
            border-collapse: collapse;
            margin-bottom: 30pt;
        }

        .customer-table > tbody > tr > td {
            vertical-align: top;
            padding: 0;
        }

        .detail-heading {
            font-size: 10pt;
            font-weight: 600;
            line-height: 1.33;
            color: #000000;
            margin-bottom: 10pt;
        }

        .detail-lines {
            font-size: 10pt;
            font-weight: 400;
            color: #687076;
            line-height: 1.33;
        }

        .detail-lines > div + div {
            margin-top: 4pt;
        }

        .divider-v-cell {
            width: 1pt;
            vertical-align: middle !important;
        }

        .divider-v {
            width: 1pt;
            height: 44pt;
            background-color: #f1f3f5;
            margin: 0 auto;
        }

        /* Items Table */
        .items-section {
            width: 531pt;
            margin-bottom: 30pt;
        }

        .items-header-box {
            width: 531pt;
            background-color: #f8f9fa;
            border: 1pt solid #f1f3f5;
            border-radius: 4pt;
            overflow: hidden;
        }

        .items-header-table,
        .items-body-table {
            width: 100%;
            border-collapse: collapse;
        }

        .items-header-table th {
            color: #687076;
            font-size: 10pt;
            font-weight: 700;
            line-height: 1.33;
            padding: 9pt 4pt;
            text-align: left;
            vertical-align: middle;
        }

        .items-header-table th.col-idx { width: 5%; padding-left: 8pt; }
        .items-header-table th.col-name { width: 40%; padding-left: 4pt; padding-right: 8pt; }
        .items-header-table th.col-qty { width: 8%; text-align: center; }
        .items-header-table th.col-price { width: 16%; padding-left: 10pt; text-align: left; }
        .items-header-table th.col-tax { width: 16%; padding-left: 4pt; text-align: left; }
        .items-header-table th.col-total { width: 15%; padding-right: 8pt; text-align: right; }

        .items-body-table td {
            padding: 12pt 4pt;
            border-bottom: 1pt solid #f1f3f5;
            vertical-align: top;
            color: #11181c;
            font-size: 10pt;
            font-weight: 400;
            line-height: 1.33;
            text-align: left;
        }

        .items-body-table tbody tr:first-child td {
            padding-top: 13pt;
        }

        .items-body-table td.col-idx { width: 5%; padding-left: 8pt; }
        .items-body-table td.col-name { width: 40%; padding-left: 4pt; padding-right: 8pt; }
        .items-body-table td.col-qty { width: 8%; text-align: center; }
        .items-body-table td.col-price { width: 16%; padding-left: 10pt; text-align: left; }
        .items-body-table td.col-tax { width: 16%; padding-left: 4pt; text-align: left; }
        .items-body-table td.col-total { width: 15%; padding-right: 8pt; text-align: right; }

        .item-subtitle {
            color: #7e868c;
            margin-top: 4pt;
        }

        .tax-rate {
            color: #7e868c;
            margin-top: 4pt;
        }

        /* Totals */
        .totals-wrapper {
            width: 531pt;
            border-collapse: collapse;
            margin-bottom: 30pt;
        }

        .totals-wrapper > tbody > tr > td {
            vertical-align: top;
            padding: 0;
        }

        .totals-table {
            width: 262pt;
            border-collapse: collapse;
        }

        .totals-table td {
            padding: 4pt 0;
            font-size: 10pt;
            font-weight: 400;
            line-height: 1.33;
        }

        .totals-label {
            color: #7e868c;
            text-align: left;
        }

        .totals-value {
            color: #11181c;
            text-align: right;
        }

        .grand-total-row td {
            padding-top: 8pt;
            font-size: 14pt;
            line-height: 1.33;
            font-weight: 700;
            color: #11181c;
        }

        /* Footer */
        .invoice-footer {
            position: fixed;
            bottom: 15pt;
            left: 30pt;
            width: 531pt;
        }

        .invoice-page.preview .invoice-footer {
            position: absolute;
        }

        .footer-top {
            width: 531pt;
            table-layout: fixed;
            border-collapse: collapse;
            margin-bottom: 18pt;
        }

        .terms-cell {
            width: 340pt;
            padding: 18pt 24pt 0 0;
            vertical-align: bottom;
            text-align: left;
        }

        .terms-title {
            font-size: 10pt;
            font-weight: 600;
            line-height: 1.33;
            color: #000000;
            margin-bottom: 10pt;
        }

        .terms-text {
            font-size: 10pt;
            font-weight: 400;
            color: #687076;
            line-height: 1.33;
        }

        .signatory-cell {
            width: 191pt;
            vertical-align: top;
            text-align: right;
            padding: 0;
        }

        .signatory-cell.has-media {
            vertical-align: bottom;
        }

        .signatory-images {
            width: 160pt;
            margin-left: auto;
            margin-bottom: 5pt;
            text-align: center;
        }

        .signatory-images img {
            max-height: 44pt;
            max-width: 100pt;
        }

        .signatory-line {
            border-top: 1pt solid #f1f3f5;
            width: 160pt;
            margin-left: auto;
            margin-bottom: 5pt;
        }

        .signatory-label {
            width: 160pt;
            margin-left: auto;
            font-size: 12pt;
            font-weight: 400;
            line-height: 1.33;
            color: #687076;
            text-align: center;
            white-space: nowrap;
        }

        .footer-bottom {
            width: 531pt;
            border-collapse: collapse;
            border-top: 1pt solid #f1f3f5;
        }

        .footer-bottom td {
            padding: 6pt 0 0 0;
            font-size: 9pt;
            font-weight: 400;
            line-height: 1.33;
            color: #7e868c;
            vertical-align: top;
        }

        .footer-email {
            color: #7e868c;
            text-decoration: none;
        }
    </style>
</head>
<body>
    @php
        $company = $invoice->company ?? null;
        $companyName = filled($company?->name) ? $company->name : 'JOVEXA SOFTLABS';
        $companyWebsite = filled(data_get($company, 'website')) ? data_get($company, 'website') : 'www.jovexa.in';
        $companyEmail = filled(data_get($company, 'email')) ? data_get($company, 'email') : 'info@jovexa.in';
        $companyPhone = filled(data_get($company, 'phone')) ? data_get($company, 'phone') : '+91 62822 01702';
        $bankName = filled(data_get($company, 'bank_name')) ? data_get($company, 'bank_name') : 'South Indian Bank, Choondacherry';
        $bankAccount = filled(data_get($company, 'bank_account_number')) ? data_get($company, 'bank_account_number') : '1234567890';
        $bankIfsc = filled(data_get($company, 'bank_ifsc')) ? data_get($company, 'bank_ifsc') : 'SIBC123456789';
        $gstin = filled($company?->vat_id) ? $company->vat_id : '************';
        $defaultLogoPath = resource_path('static/img/PDF/original-template-logo.svg');
        $logoPath = filled($logo) ? $logo : (filled($company?->logo_path) ? $company->logo_path : $defaultLogoPath);
        $logoSrc = $logoPath && file_exists($logoPath)
            ? \App\Platform\Pdf\Rendering\ImageUtils::toBase64Src($logoPath)
            : \App\Platform\Pdf\Rendering\ImageUtils::logoSrc($logoPath);
        $money = fn ($amount) => str_replace('font-family: DejaVu Sans;', "font-family: 'NotoSans';", format_money_pdf($amount, $invoice->currency));
        $plainCompanyAddress = trim(strip_tags($company_address ?? ''));
        $hasDetailedAddress = $plainCompanyAddress !== '' && strcasecmp($plainCompanyAddress, 'India') !== 0;
        $fallbackAddress = "St. Joseph's College of Engineering and Technology, Palai, Choondacherry P.O, Kottayam 686579, Kerala, India.";
        $customer = $invoice->customer ?? null;
        $customerAddress = $customer?->billingAddress ?? null;
        $customerName = $customer?->name ?? $invoice->customer_name;
        $customerEmail = $customer?->email ?? $invoice->customer_email;
        $customerPhone = $customer?->phone ?? $invoice->customer_phone;
        $customerTaxId = filled($invoice->customer_tax_id) ? $invoice->customer_tax_id : ($customer?->tax_id ?? null);
        $docLabel = filled($invoice->document_label)
            ? $invoice->document_label
            : __($invoice->isCreditNote() ? 'pdf_credit_note_label' : 'pdf_invoice_label');
        $documentFields = $documentFields ?? collect();
        $notesText = filled($notes ?? null) ? $notes : 'Thank you for doing business with us. Have a good day!';
        $sigSrc = \App\Platform\Pdf\Rendering\ImageUtils::toBase64Src($signatory?->signature ? storage_path('app/public/'.$signatory->signature) : null);
        $sealSrc = \App\Platform\Pdf\Rendering\ImageUtils::toBase64Src($signatory?->seal ? storage_path('app/public/'.$signatory->seal) : null);
        $showSig = filled($signatory) && $signatory->showSignature;
        $showSeal = filled($signatory) && $signatory->showSeal;
        $hasSignatoryMedia = ($showSig && $sigSrc) || ($showSeal && $sealSrc);
        $sigDisplayName = filled($invoice->signatory_name) ? $invoice->signatory_name : ($signatory?->name ?? null);
        $sigDisplayDesignation = filled($invoice->signatory_designation) ? $invoice->signatory_designation : ($signatory?->designation ?? null);
    @endphp

    <div class="invoice-page @if(request()->has('preview')) preview @endif">
        <!-- Header -->
        <table class="header-top">
            <tr class="header-row-top">
                <td class="company-block">
                    <table class="company-logo-row">
                        <tr>
                            @if($logoSrc)
                                <td class="company-logo-cell">
                                    <div class="company-logo">
                                        <img src="{{ $logoSrc }}" alt="Company Logo" />
                                    </div>
                                </td>
                            @endif
                            <td class="company-text-cell">
                                <div class="company-name">{{ $companyName }}</div>
                                <div class="company-website">{{ $companyWebsite }}</div>
                            </td>
                        </tr>
                    </table>
                </td>
                <td>
                    <div class="invoice-title">
                        {{ $docLabel }}
                    </div>
                </td>
            </tr>
            <tr class="header-row-bottom">
                <td class="company-block">
                    <div class="company-address">
                        @if($hasDetailedAddress)
                            {!! $company_address !!}
                        @else
                            {{ $fallbackAddress }}
                        @endif
                    </div>
                    <div class="company-contact-line">
                        GSTIN: {{ $gstin }}@if(filled($invoice->sender_pan_cin)) | PAN/CIN: {{ $invoice->sender_pan_cin }}@endif | {{ $companyEmail }} | {{ $companyPhone }}
                    </div>
                </td>
                <td>
                    <table class="meta-table">
                        <tr>
                            <td class="meta-label">Order No.</td>
                            <td class="meta-value">#{{ $invoice->invoice_number }}</td>
                        </tr>
                        @if(filled($invoice->po_number) || filled($invoice->reference_number))
                            <tr>
                                <td class="meta-label">PO / Ref No.</td>
                                <td class="meta-value">{{ $invoice->po_number ?: $invoice->reference_number }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td class="meta-label">Invoice Date</td>
                            <td class="meta-value">{{ $invoice->formattedInvoiceDate }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label">Due Date</td>
                            <td class="meta-value">{{ $invoice->formattedDueDate }}</td>
                        </tr>
                        @include('app.pdf.partials.section-extra-fields', [
                            'document' => $invoice,
                            'section' => 'header_meta',
                            'mode' => 'tr',
                            'labelClass' => 'meta-label',
                            'valueClass' => 'meta-value',
                        ])
                    </table>
                </td>
            </tr>
        </table>

        <div class="divider-h"></div>

        @include('app.pdf.partials.credit-note-banner')

        <!-- Customer & Payment -->
        <table class="customer-table">
            <tr>
                <td style="width: 244pt; padding-right: 14pt;">
                    <div class="detail-heading">Customer Details</div>
                    <div class="detail-lines">
                        @if(filled($customerName))
                            <div>{{ $customerName }}</div>
                        @endif
                        @if(filled($customerEmail))
                            <div>{{ $customerEmail }}</div>
                        @endif
                        @if(filled($customerPhone))
                            <div>{{ $customerPhone }}</div>
                        @endif
                        @if(filled($customerTaxId))
                            <div>GSTIN: {{ $customerTaxId }}</div>
                        @endif
                        @if($customerAddress)
                            @if(filled($customerAddress->address_street_1))
                                <div>{{ $customerAddress->address_street_1 }}</div>
                            @endif
                            @if(filled($customerAddress->address_street_2))
                                <div>{{ $customerAddress->address_street_2 }}</div>
                            @endif
                            @if(filled($customerAddress->city) || filled($customerAddress->state) || filled($customerAddress->zip))
                                <div>{{ collect([$customerAddress->city, $customerAddress->state, $customerAddress->zip])->filter()->implode(', ') }}</div>
                            @endif
                        @elseif(filled($invoice->customer_billing_address))
                            <div>{!! nl2br(e($invoice->customer_billing_address)) !!}</div>
                        @endif
                        @include('app.pdf.partials.section-extra-fields', ['document' => $invoice, 'section' => 'customer_details', 'mode' => 'lines'])
                    </div>
                </td>
                <td class="divider-v-cell">
                    <div class="divider-v"></div>
                </td>
                <td style="width: 48pt;"></td>
                <td style="width: 238pt;">
                    <div class="detail-heading">Payment &amp; Regulatory</div>
                    <div class="detail-lines">
                        <div>Bank: {{ $bankName }}</div>
                        <div>A/C: {{ $bankAccount }}</div>
                        <div>IFSC: {{ $bankIfsc }}</div>
                        @if(filled($invoice->payment_method))
                            <div>Method: {{ $invoice->payment_method }}</div>
                        @endif
                        @if(filled($invoice->payment_terms))
                            <div>Terms: {{ $invoice->payment_terms }}</div>
                        @endif
                        @if(filled($invoice->regularity))
                            <div>Regularity: {{ $invoice->regularity }}</div>
                        @endif
                        @if(filled($invoice->upi_id))
                            <div>UPI ID: {{ $invoice->upi_id }}</div>
                        @endif
                        @include('app.pdf.partials.section-extra-fields', ['document' => $invoice, 'section' => 'payments_regularity', 'mode' => 'lines'])
                        @foreach($documentFields as $field)
                            @php
                                $answer = $invoice->getFormattedCustomFieldValueBySlug($field->slug);
                            @endphp
                            @if(filled($answer))
                                <div>{{ $field->label }}: {{ $answer }}</div>
                            @endif
                        @endforeach
                    </div>
                </td>
            </tr>
        </table>

        <!-- Items Table -->
        <div class="items-section">
            <div class="items-header-box">
                <table class="items-header-table">
                    <thead>
                        <tr>
                            <th class="col-idx">#</th>
                            <th class="col-name">Item Name</th>
                            <th class="col-qty">Qty</th>
                            <th class="col-price">Unit Price</th>
                            <th class="col-tax">Tax</th>
                            <th class="col-total">Total</th>
                        </tr>
                    </thead>
                </table>
            </div>
            <table class="items-body-table">
                <tbody>
                    @foreach($invoice->items as $index => $item)
                        @php
                            $taxPercent = null;
                            if ($item->tax > 0) {
                                $itemTax = $item->taxes->first();
                                if ($itemTax) {
                                    $taxPercent = $itemTax->percent;
                                } elseif (($invoice->taxes ?? collect())->first()) {
                                    $taxPercent = $invoice->taxes->first()->percent;
                                }
                            }
                            $taxPercentLabel = $taxPercent !== null
                                ? rtrim(rtrim(number_format((float) $taxPercent, 2, '.', ''), '0'), '.')
                                : null;
                        @endphp
                        <tr>
                            <td class="col-idx">{{ $index + 1 }}</td>
                            <td class="col-name">
                                <div>{{ $item->name }}</div>
                                @if(filled($item->description))
                                    <div class="item-subtitle">{!! nl2br(e($item->description)) !!}</div>
                                @endif
                                @if(filled($item->hsn_sac))
                                    <div class="item-subtitle">HSN/SAC: {{ $item->hsn_sac }}</div>
                                @endif
                            </td>
                            <td class="col-qty">{{ $item->quantity }}</td>
                            <td class="col-price">{!! $money($item->price) !!}</td>
                            <td class="col-tax">
                                @if($item->tax > 0)
                                    <div>{!! $money($item->tax) !!}</div>
                                    @if($taxPercentLabel !== null && (float) $taxPercent > 0)
                                        <div class="tax-rate">{{ $taxPercentLabel }}%</div>
                                    @endif
                                @else
                                    <div>-</div>
                                @endif
                            </td>
                            <td class="col-total">{!! $money($item->total) !!}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if(method_exists($invoice, 'sectionExtraFieldsFor') && ! empty($invoice->sectionExtraFieldsFor('item_details')))
                <div style="margin-top: 6pt; font-size: 9pt; color: #687076;">
                    @include('app.pdf.partials.section-extra-fields', ['document' => $invoice, 'section' => 'item_details', 'mode' => 'lines'])
                </div>
            @endif
        </div>

        <!-- Totals -->
        <table class="totals-wrapper">
            <tr>
                <td></td>
                <td style="width: 262pt;">
                    <table class="totals-table">
                        @php
                            $totalTaxes = $invoice->tax_per_item === 'YES'
                                ? ($taxes ?? collect())
                                : ($invoice->taxes ?? collect());
                        @endphp
                        @foreach($totalTaxes as $tax)
                            <tr>
                                <td class="totals-label">{{ $tax->name }}</td>
                                <td class="totals-value">{!! $money($tax->amount) !!}</td>
                            </tr>
                        @endforeach
                        <tr>
                            <td class="totals-label">@lang('pdf_subtotal')</td>
                            <td class="totals-value">{!! $money($invoice->sub_total) !!}</td>
                        </tr>
                        @if($invoice->discount_val > 0)
                            <tr>
                                <td class="totals-label">@lang('pdf_discount_label')</td>
                                <td class="totals-value">-{!! $money($invoice->discount_val) !!}</td>
                            </tr>
                        @endif
                        <tr class="grand-total-row">
                            <td>Grand Total</td>
                            <td class="totals-value">{!! $money($invoice->total) !!}</td>
                        </tr>
                        @include('app.pdf.partials.settlement-totals', [
                            'invoice' => $invoice,
                            'labelClass' => 'totals-label',
                            'valueClass' => 'totals-value',
                        ])
                        @if(filled($invoice->amount_in_words))
                            <tr>
                                <td colspan="2" class="totals-value" style="padding-top: 6pt; font-size: 9pt; color: #7e868c;">
                                    Amount in Words: {{ $invoice->amount_in_words }}
                                </td>
                            </tr>
                        @endif
                        @include('app.pdf.partials.section-extra-fields', [
                            'document' => $invoice,
                            'section' => 'totals_signatory',
                            'mode' => 'tr_colspan',
                            'colspan' => 2,
                            'rowClass' => 'totals-value',
                        ])
                    </table>
                </td>
            </tr>
        </table>

        <!-- Footer / Terms / Signature -->
        <div class="invoice-footer">
            <table class="footer-top">
                <tr>
                    <td class="terms-cell">
                        <div class="terms-title">Terms &amp; Conditions</div>
                        <div class="terms-text">
                            {!! $notesText !!}
                            @if(filled($invoice->validity_note))
                                <div style="margin-top: 4pt;">Validity / Payment Note: {{ $invoice->validity_note }}</div>
                            @endif
                            @include('app.pdf.partials.section-extra-fields', ['document' => $invoice, 'section' => 'terms_footer', 'mode' => 'lines'])
                        </div>
                    </td>
                    <td class="signatory-cell @if($hasSignatoryMedia) has-media @endif">
                        @if($hasSignatoryMedia)
                            <div class="signatory-images">
                                @if($showSig && $sigSrc)
                                    <img src="{{ $sigSrc }}" alt="Signature" />
                                @endif
                                @if($showSeal && $sealSrc)
                                    <img src="{{ $sealSrc }}" alt="Seal" />
                                @endif
                            </div>
                        @endif
                        <div class="signatory-line"></div>
                        <div class="signatory-label">
                            @if(filled($sigDisplayName))
                                {{ $sigDisplayName }}@if(filled($sigDisplayDesignation)) / {{ $sigDisplayDesignation }}@endif
                            @else
                                Authorized Signatory or Seal
                            @endif
                        </div>
                    </td>
                </tr>
            </table>

            <table class="footer-bottom">
                <tr>
                    <td>
                        <span style="text-transform: uppercase;">{{ $companyName }}</span>
                        &nbsp;&bull;&nbsp; {{ $companyWebsite }}
                        &nbsp;&bull;&nbsp; <a href="mailto:{{ $companyEmail }}" class="footer-email">{{ $companyEmail }}</a>
                        &nbsp;&bull;&nbsp; {{ $companyPhone }}
                        @if(filled($invoice->footer_registration))
                            &nbsp;&bull;&nbsp; {{ $invoice->footer_registration }}
                        @endif
                    </td>
                    <td class="text-right" style="white-space: nowrap;">Page 1 of 1</td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
