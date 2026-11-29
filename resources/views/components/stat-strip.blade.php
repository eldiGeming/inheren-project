@props(['stats', 'dense' => false])

{{--
    One ruled surface for a row of figures, in place of a separate card (and icon) per number.
    Each stat: label, value, optional tone (text class used only when the value is not zero),
    optional hint, optional severity (renders the severity marker as the label),
    optional href (the whole tile opens the page behind the figure).
    Pass the wide-screen column count as a class, e.g. class="lg:grid-cols-4".
    $dense: tighter tiles, for six figures kept on one row on laptop screens.
    Each tile spans three rows of the strip (subgrid): labels, values and hints share row heights across
    the tiles of one line, so the figures stay on one baseline even when a label or hint wraps.
--}}
<dl {{ $attributes->class(['grid grid-cols-2 gap-px overflow-hidden rounded-xl bg-slate-200 ring-1 ring-slate-200']) }}>
    @foreach ($stats as $stat)
        @php
            $isZero = $stat['value'] === 0 || $stat['value'] === '0';
            $href = $stat['href'] ?? null;
        @endphp
        <div @class([
            'row-span-3 grid grid-rows-subgrid gap-y-0 bg-white',
            'px-4 py-3.5 sm:px-5' => ! $dense,
            'px-4 py-3 lg:px-3.5 xl:px-4' => $dense,
            'col-span-2 sm:col-span-1' => $loop->first && count($stats) % 2 === 1,
            // Linked tile: the label's link stretches over the whole tile (one tab stop, label as link text).
            'group relative transition-colors hover:bg-slate-50 has-[a:focus-visible]:bg-slate-50 has-[a:focus-visible]:outline-2 has-[a:focus-visible]:-outline-offset-2 has-[a:focus-visible]:outline-brand-600' => $href !== null,
        ])>
            <dt class="text-sm font-semibold text-slate-600">
                @if ($href !== null)
                    <a href="{{ $href }}" wire:navigate class="group-hover:text-brand-900 after:absolute after:inset-0 focus-visible:outline-none">{{ $stat['label'] }}</a>
                @elseif (isset($stat['severity']))
                    <x-severity :severity="$stat['severity']" large />
                @else
                    {{ $stat['label'] }}
                @endif
            </dt>
            <dd class="mt-1 flex items-end justify-between gap-2">
                <span @class([
                    'leading-none font-extrabold',
                    'text-3xl' => ! $dense,
                    'text-3xl lg:text-2xl xl:text-3xl' => $dense,
                    'text-slate-500' => $isZero,
                    $stat['tone'] ?? 'text-brand-900' => ! $isZero,
                ])>{{ $stat['value'] }}</span>
                @if ($href !== null)
                    <x-icon name="arrow-right" class="size-4 text-slate-400 transition-transform duration-200 group-hover:translate-x-0.5 group-hover:text-brand-700" />
                @endif
            </dd>
            @isset($stat['hint'])
                <dd class="mt-1.5 text-xs text-slate-600">{{ $stat['hint'] }}</dd>
            @endisset
        </div>
    @endforeach
</dl>
