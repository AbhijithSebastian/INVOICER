<!DOCTYPE html>
<html>
<head>
    <title>@lang($invoice->isCreditNote() ? 'pdf_credit_note_label' : 'pdf_invoice_label') - {{ $invoice->invoice_number }}</title>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    @include("app.pdf.partials.fonts")
    <style type="text/css">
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
            font-family: 'NotoSans', 'Noto Sans', Arial, sans-serif;
            color: #11181c;
            font-size: 10pt;
            line-height: 1.33;
            -webkit-font-smoothing: antialiased;
        }

        table {
            border-collapse: collapse;
        }

        table,
        th,
        td {
            box-sizing: content-box;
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
            width: auto;
            margin: 0;
            padding: 30pt 35pt 25pt 30pt;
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
            width: 100%;
            border-collapse: collapse;
        }

        .header-top > tbody > tr > td {
            vertical-align: top;
            padding: 0;
        }

        .company-block {
            width: 300pt;
        }

        .company-logo-row {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6pt;
        }

        .company-logo-cell {
            width: 47pt;
            vertical-align: top;
            padding: 0;
        }

        .company-text-cell {
            vertical-align: top;
            padding: 0;
        }

        .company-logo {
            width: 37pt;
            height: 37pt;
        }

        .company-logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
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
            line-height: 1.33;
            color: #4f4f4f;
            margin-top: 5pt;
        }

        .company-address {
            font-size: 10pt;
            color: #7e868c;
            line-height: 1.33;
        }

        .company-address h3,
        .company-address p {
            margin: 0;
            font-size: 10pt;
            font-weight: normal;
            line-height: 1.33;
        }

        .company-address h3 {
            display: none;
        }

        .invoice-meta-block {
            text-align: right;
        }

        .invoice-title {
            font-size: 22pt;
            font-weight: 700;
            line-height: 1.1;
            color: #11181c;
            margin-bottom: 16pt;
        }

        .meta-table {
            border-collapse: collapse;
            margin-left: auto;
            font-size: 10pt;
        }

        .meta-table td {
            padding: 2pt 0;
            vertical-align: top;
        }

        .meta-table td.meta-label {
            color: #7e868c;
            text-align: left;
            padding-right: 38pt;
        }

        .meta-value {
            color: #11181c;
            text-align: left;
        }

        .divider-h {
            border: 0;
            border-top: 1pt solid #f1f3f5;
            margin: 30pt 0 30pt 0;
            width: 100%;
        }

        /* Customer & Payment */
        .customer-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30pt;
        }

        .customer-table > tbody > tr > td {
            vertical-align: top;
            padding: 0;
        }

        .detail-heading {
            font-weight: 600;
            line-height: 1.2;
            color: #000000;
            margin-bottom: 10pt;
        }

        .detail-lines {
            color: #687076;
            line-height: 1.5;
        }

        .divider-v {
            width: 1pt;
            height: 44pt;
            background-color: #f1f3f5;
            margin-top: 3pt;
        }

        /* Items Table */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30pt;
        }

        .items-table thead th {
            background-color: #f8f9fa;
            border-top: 1pt solid #f1f3f5;
            border-bottom: 1pt solid #f1f3f5;
            color: #687076;
            font-size: 10pt;
            font-weight: 700;
            line-height: 1.33;
            padding: 9pt 8pt;
            text-align: left;
        }

        .items-table thead th.text-center {
            text-align: center;
        }

        .items-table thead th.text-right {
            text-align: right;
        }

        .items-table tbody td {
            padding: 12pt 8pt;
            border-bottom: 1pt solid #f1f3f5;
            vertical-align: top;
            color: #11181c;
            font-size: 10pt;
            line-height: 1.33;
        }

        .items-table tbody td.text-center {
            text-align: center;
        }

        .items-table tbody td.text-right {
            text-align: right;
        }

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
            width: 100%;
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
            line-height: 1.2;
            font-weight: 700;
            color: #11181c;
        }

        /* Footer */
        .invoice-footer {
            position: fixed;
            bottom: 16pt;
            left: 30pt;
            right: 35pt;
        }

        .invoice-page.preview .invoice-footer {
            position: absolute;
        }

        .signatory-line {
            border-top: 1pt solid #f1f3f5;
            width: 160pt;
            margin-left: auto;
            margin-bottom: 6pt;
        }

        .signatory-label {
            width: 160pt;
            margin-left: auto;
            font-size: 12pt;
            line-height: 14pt;
            color: #687076;
            text-align: center;
            white-space: nowrap;
        }

        .signatory-images {
            width: 160pt;
            margin-left: auto;
            margin-bottom: 5pt;
            text-align: center;
        }

        .signatory-images img {
            max-height: 50pt;
            max-width: 100pt;
        }

        .terms-block {
            margin-top: 7pt;
        }

        .terms-title {
            font-weight: 600;
            line-height: 12pt;
            color: #000000;
            margin-bottom: 11pt;
        }

        .terms-text {
            color: #687076;
            line-height: 1.33;
        }

        .footer-bottom {
            width: 100%;
            border-collapse: collapse;
            margin-top: 27pt;
            border-top: 1pt solid #f1f3f5;
        }

        .footer-bottom td {
            padding: 6pt 0 0 0;
            font-size: 9pt;
            line-height: 12pt;
            color: #7e868c;
            vertical-align: top;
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
        $logoPath = filled($logo) ? $logo : (filled($company?->logo_path) ? $company->logo_path : (file_exists(public_path('images/jovexa-logo.png')) ? public_path('images/jovexa-logo.png') : null));
        $logoSrc = $logoPath && file_exists($logoPath) ? \App\Platform\Pdf\Rendering\ImageUtils::toBase64Src($logoPath) : $logoPath;
        $money = fn ($amount) => str_replace('font-family: DejaVu Sans;', "font-family: 'NotoSans';", format_money_pdf($amount, $invoice->currency));
        $hasCompanyAddress = !empty($company_address) && trim(strip_tags($company_address)) !== '';
        $customer = $invoice->customer ?? null;
        $customerAddress = $customer?->billingAddress ?? null;
        $documentFields = $documentFields ?? collect();
        $notesText = filled($notes ?? null) ? $notes : 'Thank you for doing business with us. Have a good day!';
        $sigSrc = \App\Platform\Pdf\Rendering\ImageUtils::toBase64Src($signatory?->signature ? storage_path('app/public/'.$signatory->signature) : null);
        $sealSrc = \App\Platform\Pdf\Rendering\ImageUtils::toBase64Src($signatory?->seal ? storage_path('app/public/'.$signatory->seal) : null);
        $showSig = filled($signatory) && $signatory->showSignature;
        $showSeal = filled($signatory) && $signatory->showSeal;
    @endphp

    <div class="invoice-page @if(request()->has('preview')) preview @endif">
        <!-- Header -->
        <table class="header-top">
            <tr>
                <td class="company-block">
                    <table class="company-logo-row">
                        <tr>
                            <td class="company-logo-cell">
                                @if($logoSrc)
                                    <div class="company-logo">
                                        <img src="{{ $logoSrc }}" alt="Company Logo" />
                                    </div>
                                @endif
                            </td>
                            <td class="company-text-cell">
                                <div class="company-name">{{ $companyName }}</div>
                                <div class="company-website">{{ $companyWebsite }}</div>
                            </td>
                        </tr>
                    </table>
                    <div class="company-address">
                        @if($hasCompanyAddress)
                            {!! $company_address !!}<br>
                        @else
                            St. Joseph's College of Engineering and Technology, Palai,<br>
                            Choondacherry P.O, Kottayam 686579, Kerala, India.<br>
                        @endif
                        GSTIN: {{ $gstin }} | {{ $companyEmail }} | {{ $companyPhone }}
                    </div>
                </td>
                <td class="invoice-meta-block">
                    <div class="invoice-title">
                        @lang($invoice->isCreditNote() ? 'pdf_credit_note_label' : 'pdf_invoice_label')
                    </div>
                    <table class="meta-table">
                        <tr>
                            <td class="meta-label">Order No.</td>
                            <td class="meta-value">#{{ $invoice->invoice_number }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label">Invoice Date</td>
                            <td class="meta-value">{{ $invoice->formattedInvoiceDate }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label">Due Date</td>
                            <td class="meta-value">{{ $invoice->formattedDueDate }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <div class="divider-h"></div>

        <!-- Customer & Payment -->
        <table class="customer-table">
            <tr>
                <td style="width: 246pt; padding-right: 20pt;">
                    <div class="detail-heading">Customer Details</div>
                    <div class="detail-lines">
                        @if(filled($customer?->name))
                            <div>{{ $customer->name }}</div>
                        @endif
                        @if(filled($customer?->email))
                            <div>{{ $customer->email }}</div>
                        @endif
                        @if(filled($customer?->phone))
                            <div>{{ $customer->phone }}</div>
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
                        @endif
                    </div>
                </td>
                <td style="width: 1pt;">
                    <div class="divider-v"></div>
                </td>
                <td style="width: 70pt;"></td>
                <td>
                    <div class="detail-heading">Payment &amp; Regulatory</div>
                    <div class="detail-lines">
                        <div>Bank: {{ $bankName }}</div>
                        <div>A/C: {{ $bankAccount }}</div>
                        <div>IFSC: {{ $bankIfsc }}</div>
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
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 6pt;">#</th>
                    <th>Item Name</th>
                    <th class="text-center" style="width: 28pt;">Qty</th>
                    <th style="width: 60pt;">Unit Price</th>
                    <th style="width: 62pt;">Tax</th>
                    <th class="text-right" style="width: 80pt;">Total</th>
                </tr>
            </thead>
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
                        <td>{{ $index + 1 }}</td>
                        <td>
                            <div>{{ $item->name }}</div>
                            @if(filled($item->description))
                                <div class="item-subtitle">{!! nl2br(e($item->description)) !!}</div>
                            @endif
                        </td>
                        <td class="text-center">{{ $item->quantity }}</td>
                        <td class="text-right">{!! $money($item->price) !!}</td>
                        <td class="text-right">
                            @if($item->tax > 0)
                                <div>{!! $money($item->tax) !!}</div>
                                @if($taxPercentLabel !== null && (float) $taxPercent > 0)
                                    <div class="tax-rate">{{ $taxPercentLabel }}%</div>
                                @endif
                            @else
                                <div>-</div>
                            @endif
                        </td>
                        <td class="text-right">{!! $money($item->total) !!}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Totals -->
        <table class="totals-wrapper">
            <tr>
                <td></td>
                <td style="width: 262pt;">
                    <table class="totals-table">
                        <tr>
                            <td class="totals-label">@lang('pdf_subtotal')</td>
                            <td class="totals-value">{!! $money($invoice->sub_total) !!}</td>
                        </tr>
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
                    </table>
                </td>
            </tr>
        </table>

        <!-- Footer / Terms / Signature -->
        <div class="invoice-footer">
            @if($showSig || $showSeal)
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
                @if(filled($signatory?->name))
                    {{ $signatory->name }}@if(filled($signatory?->designation)) / {{ $signatory->designation }}@endif
                @else
                    Authorized Signatory or Seal
                @endif
            </div>

            <div class="terms-block">
                <div class="terms-title">Terms &amp; Conditions</div>
                <div class="terms-text">{!! $notesText !!}</div>
            </div>

            <table class="footer-bottom">
                <tr>
                    <td>
                        <span style="text-transform: uppercase;">{{ $companyName }}</span>
                        &nbsp;&bull;&nbsp; {{ $companyWebsite }}
                        &nbsp;&bull;&nbsp; {{ $companyEmail }}
                        &nbsp;&bull;&nbsp; {{ $companyPhone }}
                    </td>
                    <td class="text-right" style="white-space: nowrap;">Page 1 of 1</td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
