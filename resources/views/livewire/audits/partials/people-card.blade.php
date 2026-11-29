{{--
    Identitas Audit: the Auditee card or the Auditor card, one row per department (name, jabatan, tanggal, jam).
    Expects: $role ('auditee' or 'auditor'), $audit, $departmentRows. Binds to $departments[id][field].
    Departments are added, renamed and removed in the Auditee card; the Auditor card follows the same rows.
--}}
@php
    $isAuditee = $role === 'auditee';
    $title = $isAuditee ? 'Auditee' : 'Auditor';
    // Same columns in both cards so their rows line up when read one above the other.
    $columns = 'xl:grid-cols-[2.5rem_minmax(0,1.15fr)_minmax(0,1.15fr)_minmax(0,1fr)_9.75rem_7.25rem_2.75rem]';
@endphp

<section class="card mt-5" aria-labelledby="{{ $role }}-title">
    <div class="flex flex-col gap-3 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
        <div>
            <h2 id="{{ $role }}-title" class="flex items-center gap-2 text-base font-bold text-brand-900">
                <x-icon :name="$isAuditee ? 'user-list' : 'identification-badge'" class="size-5 text-brand-600" />
                {{ $title }}
            </h2>
            <p class="mt-1 text-sm text-slate-600">
                {{ $isAuditee
                    ? 'Penanggung jawab setiap departemen. Setiap departemen otomatis menjadi lembar Checklist, Daftar Periksa, dan baris Rekap.'
                    : 'Auditor yang memeriksa setiap departemen. Barisnya mengikuti departemen di card Auditee.' }}
            </p>
        </div>
        <div class="flex shrink-0 flex-wrap gap-2">
            @if ($departmentRows->isNotEmpty())
                <a href="{{ route('audit.audits.pdf.'.$role, $audit) }}" target="_blank" class="btn btn-primary">
                    <x-icon name="file-pdf" class="size-4" />
                    Export PDF
                </a>
            @endif
            @if ($isAuditee)
                <button type="button" wire:click="addDepartment" class="btn btn-add">
                    <x-icon name="plus" class="size-4" />
                    Tambah departemen
                </button>
            @endif
        </div>
    </div>

    @if ($departmentRows->isEmpty())
        @if ($isAuditee)
            <x-empty-state icon="buildings" title="Belum ada departemen">
                Tambahkan departemen yang akan diaudit beserta auditee-nya. Auditornya diisi di card Auditor.
            </x-empty-state>
        @else
            <x-empty-state icon="identification-badge" title="Belum ada auditor">
                Tambahkan departemen di card Auditee, lalu isi auditornya di sini.
            </x-empty-state>
        @endif
    @else
        <div class="hidden gap-3 border-b border-slate-200 bg-slate-50 px-6 py-3 text-xs font-bold tracking-wide text-brand-900 uppercase xl:grid {{ $columns }}">
            <span class="text-center">No</span>
            <span>Departemen</span>
            <span>Nama {{ $role }}</span>
            <span>Jabatan</span>
            <span>Tanggal</span>
            <span>Jam</span>
            <span class="sr-only">Aksi</span>
        </div>
        <ol class="divide-y divide-slate-100">
            @foreach ($departmentRows as $row)
                @php
                    $key = "departments.{$row->id}";
                    $confirmDelete = "Hapus departemen ini beserta {$row->items_count} item checklist dan CAR-nya?";
                @endphp
                <li wire:key="{{ $role }}-{{ $row->id }}" class="grid grid-cols-1 gap-3 px-5 py-4 sm:px-6 xl:items-start {{ $columns }}">
                    <div class="flex items-center justify-between xl:block xl:pt-2.5 xl:text-center">
                        @if ($isAuditee)
                            <span class="text-sm font-bold text-slate-600"><span class="xl:hidden">Departemen </span>{{ $loop->iteration }}</span>
                            <button type="button" wire:click="removeDepartment({{ $row->id }})" wire:confirm="{{ $confirmDelete }}"
                                    class="btn btn-icon btn-danger-ghost xl:hidden" aria-label="Hapus departemen {{ $loop->iteration }}">
                                <x-icon name="trash" class="size-4" />
                            </button>
                        @else
                            {{-- Below xl the auditor row is titled by its department (edited in the Auditee card). --}}
                            <span class="text-sm font-bold text-slate-600">{{ $loop->iteration }}<span class="break-words text-brand-900 xl:hidden">. {{ $row->displayName() }}</span></span>
                        @endif
                    </div>

                    {{-- Phones: one field per line. Tablets: two lines. Wide screens: the fields become the row's columns. --}}
                    <div class="grid gap-3 sm:grid-cols-6 xl:contents">
                        <div @class(['sm:col-span-3 xl:col-span-1', 'hidden xl:block' => ! $isAuditee])>
                            @if ($isAuditee)
                                <label for="dept-name-{{ $row->id }}" class="field-label xl:sr-only">Departemen</label>
                                <input id="dept-name-{{ $row->id }}" type="text" wire:model.live.blur="{{ $key }}.name" class="field" placeholder="contoh: Produksi">
                                @error("{$key}.name") <p class="field-error">{{ $message }}</p> @enderror
                            @else
                                <p class="field-label xl:sr-only">Departemen</p>
                                <p class="flex min-h-10 items-center text-sm font-semibold break-words text-brand-900">{{ $row->displayName() }}</p>
                            @endif
                        </div>
                        <div class="sm:col-span-3 xl:col-span-1">
                            <label for="{{ $role }}-name-{{ $row->id }}" class="field-label xl:sr-only">Nama {{ $role }}</label>
                            <input id="{{ $role }}-name-{{ $row->id }}" type="text" wire:model.live.blur="{{ $key }}.{{ $role }}" class="field"
                                   placeholder="{{ $isAuditee ? 'Penanggung jawab departemen' : 'Nama auditor' }}">
                            @error("{$key}.{$role}") <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="{{ $isAuditee ? 'sm:col-span-2' : 'sm:col-span-3' }} xl:col-span-1">
                            <label for="{{ $role }}-position-{{ $row->id }}" class="field-label xl:sr-only">Jabatan</label>
                            <input id="{{ $role }}-position-{{ $row->id }}" type="text" wire:model.live.blur="{{ $key }}.{{ $role }}_position" class="field"
                                   placeholder="{{ $isAuditee ? 'contoh: Kepala Produksi' : 'contoh: Auditor internal' }}">
                            @error("{$key}.{$role}_position") <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="{{ $isAuditee ? 'sm:col-span-2' : 'sm:col-span-3' }} xl:col-span-1">
                            <label for="{{ $role }}-date-{{ $row->id }}" class="field-label xl:sr-only">Tanggal</label>
                            <input id="{{ $role }}-date-{{ $row->id }}" type="date" wire:model.live.change="{{ $key }}.{{ $role }}_date" class="field">
                            @error("{$key}.{$role}_date") <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="{{ $isAuditee ? 'sm:col-span-2' : 'sm:col-span-3' }} xl:col-span-1">
                            <label for="{{ $role }}-time-{{ $row->id }}" class="field-label xl:sr-only">Jam</label>
                            <input id="{{ $role }}-time-{{ $row->id }}" type="time" wire:model.live.change="{{ $key }}.{{ $role }}_time" class="field">
                            @error("{$key}.{$role}_time") <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="hidden justify-center xl:flex">
                        @if ($isAuditee)
                            <button type="button" wire:click="removeDepartment({{ $row->id }})" wire:confirm="{{ $confirmDelete }}"
                                    class="btn btn-icon btn-danger-ghost" aria-label="Hapus departemen {{ $loop->iteration }}">
                                <x-icon name="trash" class="size-4" />
                            </button>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    @endif
</section>
