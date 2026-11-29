{{--
    Read-only CAR card. Expects $finding (from AuditReport::findings()).
    Used on the Kesimpulan page and in the admin CAR register.
--}}
@php
    $item = $finding['item'];
    $action = $finding['action'];
    $status = $action?->status ?? \App\Enums\CarStatus::Open;
@endphp

<div class="overflow-hidden rounded-xl ring-1 ring-slate-300">
    <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 border-b border-slate-200 bg-slate-50 px-4 py-2.5">
        <span class="text-sm font-extrabold tracking-wide text-brand-900 tabular-nums">{{ $finding['number'] }}</span>
        <span class="text-sm font-semibold text-slate-700">{{ $finding['department']->displayName() }}</span>
        <x-severity :severity="$finding['severity']" />
        <x-car-status :status="$status" class="sm:ml-auto" />
    </div>
    <dl class="grid gap-x-6 gap-y-3 p-4 text-sm sm:grid-cols-2">
        <div class="sm:col-span-2">
            <dt class="font-semibold text-slate-700">Poin pemeriksaan</dt>
            <dd class="text-slate-800">{{ $item->question }}</dd>
        </div>
        <div class="sm:col-span-2">
            <dt class="font-semibold text-slate-700">Bukti objektif</dt>
            <dd class="text-slate-800">{{ $item->evidence ?: '-' }}</dd>
        </div>
        <div class="sm:col-span-2">
            <dt class="font-semibold text-slate-700">B. Akar masalah</dt>
            <dd class="whitespace-pre-line text-slate-800">{{ $action?->root_cause ?: '-' }}</dd>
        </div>
        @foreach ([
            ['C. Tindakan koreksi', $action?->correction, $action?->correction_pic, $action?->correction_due_date],
            ['D. Tindakan perbaikan', $action?->prevention, $action?->prevention_pic, $action?->prevention_due_date],
        ] as [$heading, $text, $pic, $due])
            <div>
                <dt class="font-semibold text-slate-700">{{ $heading }}</dt>
                <dd class="whitespace-pre-line text-slate-800">{{ $text ?: '-' }}</dd>
                <dd class="mt-1.5">
                    <x-audit.meta-list small :items="[
                        'PIC' => $pic ?: '-',
                        'Target' => $due?->translatedFormat('d M Y') ?? '-',
                    ]" />
                </dd>
            </div>
        @endforeach
        <div class="sm:col-span-2">
            <dt class="font-semibold text-slate-700">E. Verifikasi</dt>
            <dd class="text-slate-800">{{ $action?->verification_note ?: 'Menunggu verifikasi tindak lanjut.' }}</dd>
        </div>
    </dl>
</div>
