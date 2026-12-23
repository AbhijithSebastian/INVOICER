@php
    $sigSrc = \App\Platform\Pdf\Rendering\ImageUtils::toBase64Src($signatory?->signature ? storage_path('app/public/'.$signatory->signature) : null);
    $sealSrc = \App\Platform\Pdf\Rendering\ImageUtils::toBase64Src($signatory?->seal ? storage_path('app/public/'.$signatory->seal) : null);
    $showSig = filled($signatory) && $signatory->showSignature;
    $showSeal = filled($signatory) && $signatory->showSeal;
    $documentModel = $invoice ?? $estimate ?? null;
    $displaySignatoryName = filled($documentModel?->signatory_name) ? $documentModel->signatory_name : ($signatory?->name ?? null);
    $displaySignatoryDesignation = filled($documentModel?->signatory_designation) ? $documentModel->signatory_designation : ($signatory?->designation ?? null);
@endphp
<table class="signature-block">
    <tr>
        <td style="width: 70%;">
            @if($showSig && $sigSrc)
                <img class="signature-image" src="{{ $sigSrc }}" alt="Signature" />
            @else
                <div style="border-top: 1px solid #d1d5db; padding-top: 4px; height: 56px;"></div>
            @endif
        </td>
        <td style="width: 30%;">
            @if($showSeal && $sealSrc)
                <img class="signature-image" src="{{ $sealSrc }}" alt="Seal" />
            @endif
        </td>
    </tr>
    <tr>
        <td colspan="2" style="text-align: center; padding-top: 6px; border-top: 1px solid #d1d5db;">
            @if(filled($displaySignatoryName))
                {{ $displaySignatoryName }}
                @if(filled($displaySignatoryDesignation))
                    &nbsp;/&nbsp; {{ $displaySignatoryDesignation }}
                @endif
            @else
                Authorized Signatory
            @endif
        </td>
    </tr>
    @include('app.pdf.partials.section-extra-fields', [
        'document' => $documentModel,
        'section' => 'totals_signatory',
        'mode' => 'tr_colspan',
        'colspan' => 2,
        'rowClass' => 'text-center',
    ])
</table>
