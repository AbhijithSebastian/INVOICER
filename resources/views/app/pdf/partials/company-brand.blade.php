{{-- Company logo or company name, using the same resolution as invoice1. --}}
@php
    $brandCompany = $invoice->customer?->company ?? $invoice->company ?? null;
    $companyBrandName = filled($brandCompany?->name)
        ? $brandCompany->name
        : null;
    $companyBrandLogoSrc = \App\Platform\Pdf\Rendering\ImageUtils::logoSrc($logo ?? null);
    $companyBrandClass = $class ?? 'header-logo';
    $companyBrandTag = $tag ?? 'h1';
@endphp
@if ($companyBrandLogoSrc)
    <img class="{{ $companyBrandClass }}" @if (! empty($imageStyle)) style="{{ $imageStyle }}" @endif src="{{ $companyBrandLogoSrc }}" alt="Company Logo">
@elseif ($companyBrandName)
    <{{ $companyBrandTag }} class="{{ $companyBrandClass }}" @if (! empty($nameStyle)) style="{{ $nameStyle }}" @endif>{{ $companyBrandName }}</{{ $companyBrandTag }}>
@endif
