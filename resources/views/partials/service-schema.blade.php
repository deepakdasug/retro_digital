@php
    $payload = \App\Support\SeoSchema::servicePage($service);
@endphp

@if(!empty($payload['raw_custom']))
    @if(str_contains($payload['raw_custom'], '<script'))
        {!! $payload['raw_custom'] !!}
    @else
        <script type="application/ld+json">{!! $payload['raw_custom'] !!}</script>
    @endif
@endif

@foreach($payload['schemas'] as $schemaNode)
    <script type="application/ld+json">@json($schemaNode, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)</script>
@endforeach
