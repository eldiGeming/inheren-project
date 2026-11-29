@props(['company', 'title', 'meta' => []])

{{--
    Kop dokumen: formal header used on the printable sheets (mirrors the PDF layout).
    $meta is label => value, printed as aligned "Label : value" rows. From sm up the logo box stretches to the
    height of the title block, so its top lines up with the title and its bottom with the last row (No. audit).
--}}
<div class="flex flex-col-reverse gap-4 border-b-2 border-brand-900 pb-5 sm:flex-row sm:items-stretch sm:justify-between">
    <div class="min-w-0">
        <h2 class="text-xl leading-tight font-extrabold tracking-wide text-brand-900 uppercase sm:text-2xl">{{ $title }}</h2>
        @if ($meta !== [])
            <x-audit.meta-list :items="$meta" class="mt-2" />
        @endif
    </div>
    {{-- The logo is absolutely placed so a tall image can never make the box taller than the title block. --}}
    <div class="relative h-16 w-32 shrink-0 rounded-lg bg-slate-50 ring-1 ring-slate-200 sm:h-auto sm:min-h-16 sm:w-36">
        @if ($company->logoUrl())
            <img src="{{ $company->logoUrl() }}" alt="Logo {{ $company->name }}" class="absolute inset-0 size-full object-contain p-1.5" draggable="false">
        @else
            <span class="absolute inset-0 grid place-items-center text-xs text-slate-500 italic">Logo client</span>
        @endif
    </div>
</div>
