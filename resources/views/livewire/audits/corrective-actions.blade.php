<div data-draft-scope="audit-{{ $audit->id }}">
    <x-audit.header :audit="$audit" current="car" :counts="$this->stepCounts">
        <x-slot:actions>
            <x-audit.saving />
        </x-slot:actions>
    </x-audit.header>

    {{-- carSpy (resources/js/car-spy.js) marks the CAR picked from the list or being read while scrolling. --}}
    <div x-data="carSpy">
    <section class="card p-5 sm:p-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-lg font-extrabold text-brand-900">Corrective Action Request</h2>
                <p @class(['mt-0.5 text-sm font-semibold tabular-nums', 'text-red-700' => $findings->isNotEmpty(), 'text-slate-600' => $findings->isEmpty()])>{{ $findings->count() }} temuan</p>
                <p class="mt-1 max-w-2xl text-sm text-slate-600">Setiap item Tidak Sesuai (Major, Minor, Observasi) otomatis menjadi satu lembar CAR. Seluruh lembar diekspor menjadi satu file PDF dokumen tindakan korektif.</p>
            </div>
            @if ($findings->isNotEmpty())
                <a href="{{ route('audit.audits.pdf.car', $audit) }}" target="_blank" class="btn btn-primary shrink-0">
                    <x-icon name="file-pdf" class="size-4" />
                    Export PDF semua CAR
                </a>
            @endif
        </div>

        @if ($findings->isNotEmpty())
            <div class="mt-5 grid gap-3 border-t border-slate-100 pt-5 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($findings as $finding)
                    @php $sheetId = Str::lower($finding['number']); @endphp
                    <a href="#{{ $sheetId }}" wire:key="chip-{{ $finding['item']->id }}" x-on:click.prevent="go('{{ $sheetId }}')"
                       class="group rounded-xl p-4 ring-inset transition hover:-translate-y-0.5"
                       x-bind:class="isActive('{{ $sheetId }}') ? 'bg-white ring-[3px] ring-brand-900' : 'bg-slate-50 ring-1 ring-slate-200 hover:bg-white hover:ring-2 hover:ring-brand-900'">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-sm font-extrabold tracking-wide text-brand-900 tabular-nums group-hover:underline group-hover:underline-offset-4">{{ $finding['number'] }}</span>
                            <x-severity :severity="$finding['severity']" />
                        </div>
                        <p class="mt-2 text-sm font-bold text-brand-900">{{ $finding['department']->displayName() }}</p>
                        <p class="mt-0.5 line-clamp-2 text-sm text-slate-600">{{ $finding['item']->evidence ?: $finding['item']->question }}</p>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    @if ($findings->isEmpty())
        <x-empty-state icon="check-circle" title="Belum ada temuan Tidak Sesuai" class="card mt-5">
            Tandai item pemeriksaan sebagai Tidak Sesuai (Major, Minor, atau Observasi) di Daftar Periksa untuk menerbitkan CAR.
            <x-slot:actions>
                <a href="{{ route('audit.audits.inspection', $audit) }}" wire:navigate class="btn btn-primary">Buka Daftar Periksa</a>
            </x-slot:actions>
        </x-empty-state>
    @endif

    @if ($findings->count() > 1)
        {{-- Stays on screen while scrolling through long CAR sheets; the CAR being read is filled navy. --}}
        <nav class="sticky top-14 z-20 -mx-4 mt-5 border-b border-slate-300 bg-canvas px-4 py-2.5 sm:-mx-6 sm:px-6 lg:top-0 lg:-mx-8 lg:px-8" aria-label="Lompat ke CAR">
            <div class="flex items-center gap-2 overflow-x-auto [scrollbar-width:thin]">
                <span class="shrink-0 text-xs font-semibold text-slate-600">Lompat ke</span>
                @foreach ($findings as $finding)
                    @php $sheetId = Str::lower($finding['number']); @endphp
                    <button type="button" wire:key="jump-{{ $finding['item']->id }}" x-on:click="go('{{ $sheetId }}')"
                            x-bind:aria-current="isActive('{{ $sheetId }}') ? 'true' : 'false'"
                            class="btn btn-sm shrink-0 tabular-nums"
                            x-bind:class="isActive('{{ $sheetId }}') ? 'bg-brand-900 text-white hover:bg-brand-800' : 'bg-white text-brand-900 ring-1 ring-slate-300 ring-inset hover:bg-slate-100'">
                        {{ $finding['number'] }}
                    </button>
                @endforeach
            </div>
        </nav>
    @endif

    <div class="mt-5 space-y-6">
        @foreach ($findings as $finding)
            @php
                $item = $finding['item'];
                $department = $finding['department'];
                $key = "cars.{$item->id}";
            @endphp
            @continue(! isset($cars[$item->id]))
            @php $sheetId = Str::lower($finding['number']); @endphp
            {{-- Hover: 2px navy frame. Active (picked or being read): 3px navy frame. --}}
            <article id="{{ $sheetId }}" data-car-sheet wire:key="car-{{ $item->id }}"
                     class="sheet scroll-mt-32 p-5 transition-[box-shadow,border-color] duration-200 hover:border-brand-900 hover:ring-1 hover:ring-brand-900 sm:p-8 lg:scroll-mt-20"
                     x-bind:class="isActive('{{ $sheetId }}') && 'border-brand-900 ring-2 hover:ring-2 ring-brand-900'">
                {{-- Viewer bar above the paper: actions for this one CAR, kept apart from the document content. --}}
                <div class="-mx-5 -mt-5 mb-5 flex flex-wrap items-center justify-between gap-2 rounded-t-xl border-b border-slate-200 bg-slate-50 px-5 py-2.5 sm:-mx-8 sm:-mt-8 sm:mb-8 sm:px-8">
                    <p class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                        <span class="font-extrabold text-brand-900 tabular-nums">{{ $finding['number'] }}</span>
                        <span class="font-semibold text-slate-700">{{ $department->displayName() }}</span>
                        <x-severity :severity="$finding['severity']" />
                    </p>
                    <a href="{{ route('audit.audits.pdf.car.item', [$audit, $item]) }}" target="_blank" class="btn btn-sm btn-secondary">
                        <x-icon name="file-pdf" class="size-4" />
                        PDF {{ $finding['number'] }}
                    </a>
                </div>

                {{-- Kop: like x-audit.doc-header, the CAR number and logo boxes are as tall as the title block. --}}
                <div class="flex flex-col-reverse gap-4 border-b-2 border-brand-900 pb-5 sm:flex-row sm:items-stretch sm:justify-between">
                    <div class="min-w-0">
                        <h3 class="text-lg leading-tight font-extrabold text-brand-900 uppercase sm:text-xl">Dokumen tindakan korektif &amp; perbaikan</h3>
                        <x-audit.meta-list class="mt-2" :items="[
                            'Client' => $audit->company->name,
                            'No. audit' => $audit->audit_number ?: '-',
                        ]" />
                    </div>
                    <div class="flex shrink-0 items-stretch gap-3 self-end sm:self-auto">
                        <dl class="flex flex-col overflow-hidden rounded-lg text-right ring-1 ring-slate-400">
                            <dt class="border-b border-slate-300 bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">Nomor CAR</dt>
                            <dd class="flex flex-1 items-center justify-end px-3 py-1.5 text-lg font-extrabold text-brand-900 tabular-nums">{{ $finding['number'] }}</dd>
                        </dl>
                        <div class="relative h-16 w-28 rounded-lg bg-slate-50 ring-1 ring-slate-200 sm:h-auto sm:min-h-16">
                            @if ($audit->company->logoUrl())
                                <img src="{{ $audit->company->logoUrl() }}" alt="Logo {{ $audit->company->name }}" class="absolute inset-0 size-full object-contain p-1.5" draggable="false">
                            @else
                                <span class="absolute inset-0 grid place-items-center text-xs text-slate-500 italic">Logo</span>
                            @endif
                        </div>
                    </div>
                </div>

                <dl class="mt-5 grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-4 text-sm ring-1 ring-slate-200 ring-inset lg:grid-cols-4">
                    <div><dt class="text-slate-600">Departemen</dt><dd class="font-bold text-brand-900">{{ $department->displayName() }}</dd></div>
                    <div><dt class="text-slate-600">Auditee</dt><dd class="font-semibold">{{ $department->auditee ?: '-' }}</dd></div>
                    <div><dt class="text-slate-600">Auditor</dt><dd class="font-semibold">{{ $department->auditor ?: '-' }}</dd></div>
                    <div><dt class="text-slate-600">Kategori temuan</dt><dd class="mt-0.5"><x-severity :severity="$finding['severity']" large /></dd></div>
                </dl>

                <div class="mt-5 space-y-4">
                    <section class="overflow-hidden rounded-xl ring-1 ring-slate-300">
                        <h4 class="bg-slate-100 px-4 py-2.5 text-xs font-extrabold tracking-wide text-brand-900 uppercase">A. Uraian ketidaksesuaian &amp; bukti objektif</h4>
                        <x-audit.meta-list body class="p-4" :items="[
                            'Criteria / standar' => $finding['criteria'],
                            'Poin pemeriksaan' => $item->question,
                            'Bukti objektif temuan' => $item->evidence ?: '-',
                        ]" />
                    </section>

                    <section class="overflow-hidden rounded-xl ring-1 ring-slate-300">
                        <div class="bg-slate-100 px-4 py-2.5">
                            <h4 class="text-xs font-extrabold tracking-wide text-brand-900 uppercase"><label for="rc-{{ $item->id }}">B. Analisis akar masalah</label></h4>
                            <p class="mt-0.5 text-xs font-medium text-slate-600">Root cause analysis</p>
                        </div>
                        <div class="p-4">
                            <textarea id="rc-{{ $item->id }}" rows="3" wire:model.live.blur="{{ $key }}.root_cause" class="field" placeholder="Jelaskan penyebab utama ketidaksesuaian"></textarea>
                            @error("{$key}.root_cause") <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    </section>

                    {{-- "prevention" is the database column of section D, which the client renamed to Tindakan perbaikan. --}}
                    @foreach ([
                        ['prefix' => 'correction', 'letter' => 'C', 'title' => 'Tindakan koreksi', 'hint' => 'Penanganan langsung atas temuan', 'placeholder' => 'Tuliskan penanganan segera atas temuan ini'],
                        ['prefix' => 'prevention', 'letter' => 'D', 'title' => 'Tindakan perbaikan', 'hint' => 'Mengatasi akar masalah agar tidak terulang', 'placeholder' => 'Tuliskan langkah perbaikan agar masalah serupa tidak terulang'],
                    ] as $section)
                        <section class="overflow-hidden rounded-xl ring-1 ring-slate-300">
                            {{-- The hint gets its own line under the title instead of trailing beside it. --}}
                            <div class="bg-slate-100 px-4 py-2.5">
                                <h4 class="text-xs font-extrabold tracking-wide text-brand-900 uppercase">
                                    <label for="{{ $section['prefix'] }}-{{ $item->id }}">{{ $section['letter'] }}. {{ $section['title'] }}</label>
                                </h4>
                                <p class="mt-0.5 text-xs font-medium text-slate-600">{{ $section['hint'] }}</p>
                            </div>
                            <div class="space-y-3 p-4">
                                <textarea id="{{ $section['prefix'] }}-{{ $item->id }}" rows="3" wire:model.live.blur="{{ $key }}.{{ $section['prefix'] }}" class="field" placeholder="{{ $section['placeholder'] }}"></textarea>
                                @error("{$key}.{$section['prefix']}") <p class="field-error">{{ $message }}</p> @enderror
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <label for="{{ $section['prefix'] }}-pic-{{ $item->id }}" class="field-label">PIC<span class="sr-only"> {{ Str::lower($section['title']) }}</span></label>
                                        <input id="{{ $section['prefix'] }}-pic-{{ $item->id }}" type="text" wire:model.live.blur="{{ $key }}.{{ $section['prefix'] }}_pic" class="field" placeholder="Nama PIC">
                                        @error("{$key}.{$section['prefix']}_pic") <p class="field-error">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label for="{{ $section['prefix'] }}-due-{{ $item->id }}" class="field-label">Target tanggal selesai</label>
                                        <input id="{{ $section['prefix'] }}-due-{{ $item->id }}" type="date" wire:model.live.change="{{ $key }}.{{ $section['prefix'] }}_due_date" class="field">
                                        @error("{$key}.{$section['prefix']}_due_date") <p class="field-error">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                            </div>
                        </section>
                    @endforeach

                    <section class="overflow-hidden rounded-xl ring-1 ring-slate-300">
                        <h4 class="bg-slate-100 px-4 py-2.5 text-xs font-extrabold tracking-wide text-brand-900 uppercase">E. Verifikasi efektivitas &amp; status CAR</h4>
                        <div class="grid gap-3 p-4 sm:grid-cols-12">
                            <div class="sm:col-span-8">
                                <label for="vn-{{ $item->id }}" class="field-label">Catatan verifikasi auditor</label>
                                <input id="vn-{{ $item->id }}" type="text" wire:model.live.blur="{{ $key }}.verification_note" class="field" placeholder="Hasil verifikasi bukti perbaikan">
                                @error("{$key}.verification_note") <p class="field-error">{{ $message }}</p> @enderror
                            </div>
                            <div class="sm:col-span-4">
                                <label for="st-{{ $item->id }}" class="field-label">Status CAR</label>
                                <select id="st-{{ $item->id }}" wire:model.live="{{ $key }}.status"
                                        @class(['field font-semibold', 'text-emerald-800' => $cars[$item->id]['status'] === 'closed', 'text-amber-800' => $cars[$item->id]['status'] !== 'closed'])>
                                    @foreach (\App\Enums\CarStatus::cases() as $status)
                                        <option value="{{ $status->value }}">{{ $status->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </section>
                </div>
            </article>
        @endforeach
    </div>

    </div>

    <x-audit.step-nav :audit="$audit" current="car" />
</div>
