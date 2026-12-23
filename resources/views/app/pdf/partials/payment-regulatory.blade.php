@php
    $doc = $document ?? $invoice ?? $estimate ?? null;
    $paymentExtras = $doc && method_exists($doc, 'sectionExtraFieldsFor')
        ? $doc->sectionExtraFieldsFor('payments_regularity')
        : [];
    $hasPaymentMeta = filled($doc?->payment_method)
        || filled($doc?->payment_terms)
        || filled($doc?->regularity)
        || filled($doc?->upi_id)
        || ! empty($paymentExtras);
@endphp
@if($hasPaymentMeta)
    <div style="margin: 12px 30px 0 30px; font-size: 11px; line-height: 16px; color: #595959;">
        <div style="font-weight: bold; color: #040405; margin-bottom: 4px;">Payment &amp; Regulatory</div>
        @if(filled($doc->payment_method))
            <div>Payment Method: {{ $doc->payment_method }}</div>
        @endif
        @if(filled($doc->payment_terms))
            <div>Payment Terms: {{ $doc->payment_terms }}</div>
        @endif
        @if(filled($doc->regularity))
            <div>Regularity: {{ $doc->regularity }}</div>
        @endif
        @if(filled($doc->upi_id))
            <div>UPI ID: {{ $doc->upi_id }}</div>
        @endif
        @include('app.pdf.partials.section-extra-fields', ['document' => $doc, 'section' => 'payments_regularity', 'mode' => 'lines'])
    </div>
@endif
