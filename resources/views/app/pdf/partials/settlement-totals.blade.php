@php
    $creditedTotal = $invoice->relationLoaded('creditNotes') ? -(int) $invoice->creditNotes->sum('total') : 0;
    $amountPaid = (int) $invoice->total - (int) $invoice->due_amount - $creditedTotal;
    $pdfCurrency = $invoice->customer?->currency ?? $invoice->currency;
@endphp

@if($creditedTotal > 0)
    <tr>
        <td class="{{ $labelClass ?? 'totals-label' }}">@lang('pdf_amount_credited')</td>
        <td class="{{ $valueClass ?? 'totals-value' }}">{!! format_money_pdf($creditedTotal, $pdfCurrency) !!}</td>
    </tr>
@endif

@if($amountPaid > 0)
    <tr>
        <td class="{{ $labelClass ?? 'totals-label' }}">@lang('pdf_amount_paid')</td>
        <td class="{{ $valueClass ?? 'totals-value' }}">{!! format_money_pdf($amountPaid, $pdfCurrency) !!}</td>
    </tr>
@endif

@if($creditedTotal > 0 || $amountPaid > 0)
    <tr>
        <td class="{{ $labelClass ?? 'totals-label' }}">@lang('pdf_amount_due')</td>
        <td class="{{ $valueClass ?? 'totals-value' }}">{!! format_money_pdf($invoice->due_amount, $pdfCurrency) !!}</td>
    </tr>
@endif
