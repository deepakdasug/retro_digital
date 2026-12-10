@php($breadcrumbNode = \App\Support\SeoSchema::breadcrumbs($items ?? []))
@if($breadcrumbNode)
    <script type="application/ld+json">@json($breadcrumbNode, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)</script>
@endif
