@props(['items', 'body' => false, 'small' => false])

{{--
    "Label : value" rows with every colon in one column, like a typed form ("Client    : PT ...").
    $items is label => plain text. Kop style (default): muted label, bold value. $small: text-xs.
    $body: bold label, normal value, for long labels inside a section. On phones its labels sit above
    their values (a colon column would squeeze the values into a sliver); from sm up the colons align.
--}}
<dl {{ $attributes->class([
    'grid gap-x-2',
    'grid-cols-[max-content_minmax(0,1fr)] gap-y-1' => ! $body,
    'grid-cols-1 sm:grid-cols-[max-content_minmax(0,1fr)] sm:gap-y-1.5' => $body,
    'text-xs' => $small,
    'text-sm' => ! $small,
]) }}>
    @foreach ($items as $label => $value)
        <dt @class(['font-semibold text-slate-800' => $body, 'text-slate-600' => ! $body])>{{ $label }}</dt>
        <dd @class(['flex min-w-0 gap-2', 'mb-2.5 last:mb-0 sm:mb-0' => $body])>
            <span aria-hidden="true" @class(['text-slate-500', 'hidden sm:inline' => $body])>:</span>
            <span @class(['min-w-0 break-words', 'text-slate-800' => $body, 'font-semibold text-slate-900' => ! $body])>{{ $value }}</span>
        </dd>
    @endforeach
</dl>
