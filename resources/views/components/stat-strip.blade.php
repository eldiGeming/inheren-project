@props(['stats'])

{{--
    One ruled surface for a row of figures, in place of a separate card (and icon) per number.
    Each stat: label, value, optional tone (text class used only when the value is not zero),
    optional hint, optional severity (renders the severity marker as the label),
    optional href (the whole tile opens the page behind the figure; "#id" jumps within the page).
    Pass the wide-screen column count as a class, e.g. class="lg:grid-cols-4".
    Value and hint sit at the bottom of every tile, so figures stay on one line even when a label wraps.
--}}
<dl {{ $attributes->class(['grid grid-cols-2 gap-px overflow-hidden rounded-xl bg-slate-200 ring-1 ring-slate-200']) }}>
    @foreach ($stats as $stat)
        @php
            $isZero = $stat['value'] === 0 || $stat['value'] === '0';
            $href = $stat['href'] ?? null;
            $isJump = $href !== null && str_starts_with($href, '#');
        @endphp
        <div @class([
            'flex flex-col bg-white px-4 py-3.5 sm:px-5',
            'col-span-2 sm:col-span-1' => $loop->first && count($stats) % 2 === 1,
            // Linked tile: the label's link stretches over the whole tile (one tab stop, label as link text).
            'group relative transition-colors hover:bg-slate-50 has-[a:focus-visible]:bg-slate-50 has-[a:focus-visible]:outline-2 has-[a:focus-visible]:-outline-offset-2 has-[a:focus-visible]:outline-brand-600' => $href !== null,
        ])>
            <dt class="text-sm font-semibold text-slate-600">
                @if ($href !== null)
                    <a href="{{ $href }}" @unless ($isJump) wire:navigate @endunless
                       class="group-hover:text-brand-900 after:absolute after:inset-0 focus-visible:outline-none">{{ $stat['label'] }}</a>
                @elseif (isset($stat['severity']))
                    <x-severity :severity="$stat['severity']" large />
                @else
                    {{ $stat['label'] }}
                @endif
            </dt>
            <dd class="mt-auto flex items-end justify-between gap-2 pt-1">
                <span @class([
                    'text-3xl leading-none font-extrabold',
                    'text-slate-500' => $isZero,
                    $stat['tone'] ?? 'text-brand-900' => ! $isZero,
                ])>{{ $stat['value'] }}</span>
                @if ($href !== null)
                    <x-icon :name="$isJump ? 'arrow-down' : 'arrow-right'"
                            @class([
                                'size-4 text-slate-400 transition-transform duration-200 group-hover:text-brand-700',
                                'group-hover:translate-y-0.5' => $isJump,
                                'group-hover:translate-x-0.5' => ! $isJump,
                            ]) />
                @endif
            </dd>
            @isset($stat['hint'])
                <dd class="mt-1.5 text-xs text-slate-600">{{ $stat['hint'] }}</dd>
            @endisset
        </div>
    @endforeach
</dl>
