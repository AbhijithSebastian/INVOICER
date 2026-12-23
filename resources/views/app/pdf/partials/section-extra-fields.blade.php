@php
    $doc = $document ?? $invoice ?? $estimate ?? null;
    $entries = $doc && method_exists($doc, 'sectionExtraFieldsFor')
        ? $doc->sectionExtraFieldsFor($section ?? '')
        : [];
    $mode = $mode ?? 'lines';
@endphp
@if(! empty($entries))
    @if($mode === 'tr')
        @foreach($entries as $entry)
            <tr>
                <td class="{{ $labelClass ?? '' }}">{{ $entry['label'] !== '' ? $entry['label'] : 'Extra' }}</td>
                <td class="{{ $valueClass ?? '' }}">{{ $entry['value'] }}</td>
            </tr>
        @endforeach
    @elseif($mode === 'tr_colspan')
        @foreach($entries as $entry)
            <tr>
                <td colspan="{{ $colspan ?? 2 }}" class="{{ $rowClass ?? '' }}">
                    @if($entry['label'] !== ''){{ $entry['label'] }}: @endif{{ $entry['value'] }}
                </td>
            </tr>
        @endforeach
    @elseif($mode === 'stacked')
        @foreach($entries as $entry)
            <{{ $tag ?? 'h4' }}>@if($entry['label'] !== ''){{ $entry['label'] }}: @endif{{ $entry['value'] }}</{{ $tag ?? 'h4' }}>
        @endforeach
    @elseif($mode === 'inline')
        @foreach($entries as $entry)
            &nbsp;&bull;&nbsp; @if($entry['label'] !== ''){{ $entry['label'] }}: @endif{{ $entry['value'] }}
        @endforeach
    @else
        @foreach($entries as $entry)
            <div class="{{ $lineClass ?? '' }}">
                @if($entry['label'] !== ''){{ $entry['label'] }}: @endif{{ $entry['value'] }}
            </div>
        @endforeach
    @endif
@endif
