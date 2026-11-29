@extends('pdf.layout')

@section('content')
    @forelse ($findings as $finding)
        @php
            $item = $finding['item'];
            $department = $finding['department'];
            $action = $finding['action'];
            $severityClass = ['major' => 'major', 'minor' => 'minor', 'observasi' => 'obs'][$finding['severity']->value];
        @endphp

        @include('pdf.partials.kop', [
            'kicker' => 'Corrective Action Request (CAR)',
            'title' => 'Dokumen Tindakan Korektif & Perbaikan',
            'meta' => [
                'Client' => $audit->company->name,
                'No. audit' => $audit->audit_number ?: '-',
                'Tanggal audit' => $audit->audit_date?->translatedFormat('d F Y') ?? '-',
            ],
            'logo' => $logo,
            'carNumber' => $finding['number'],
        ])

        <table class="info">
            <tr>
                <td style="width: 28%;"><span class="label">Departemen</span><b class="navy">{{ $department->displayName() }}</b></td>
                <td style="width: 24%;"><span class="label">Auditee</span><b>{{ $department->auditee ?: '-' }}</b></td>
                <td style="width: 24%;"><span class="label">Auditor</span><b>{{ $department->auditor ?: '-' }}</b></td>
                <td><span class="label">Kategori temuan</span><span class="pill {{ $severityClass }}">TIDAK SESUAI ({{ strtoupper($finding['severity']->label()) }})</span></td>
            </tr>
        </table>

        <div class="section">
            <div class="section-title">A. Uraian ketidaksesuaian &amp; bukti objektif<div class="section-hint">Diisi auditor</div></div>
            <div class="section-body">
                @include('pdf.partials.meta', ['body' => true, 'rows' => [
                    'Criteria / standar' => $finding['criteria'],
                    'Poin pemeriksaan' => $item->question,
                    'Bukti objektif temuan' => $item->evidence ?: '-',
                ]])
            </div>
        </div>

        <div class="section">
            <div class="section-title">B. Analisis akar masalah<div class="section-hint">Root cause analysis</div></div>
            <div class="section-body pre" style="min-height: 34px;">{{ $action?->root_cause ?: '-' }}</div>
        </div>

        {{-- The hint sits on its own line under the section title, never trailing beside it. --}}
        @foreach ([
            ['C. Tindakan koreksi', 'Penanganan langsung atas temuan', $action?->correction, $action?->correction_pic, $action?->correction_due_date],
            ['D. Tindakan perbaikan', 'Mengatasi akar masalah agar tidak terulang', $action?->prevention, $action?->prevention_pic, $action?->prevention_due_date],
        ] as [$heading, $hint, $text, $pic, $due])
            <div class="section">
                <div class="section-title">{{ $heading }}<div class="section-hint">{{ $hint }}</div></div>
                <div class="section-body">
                    <div class="pre" style="min-height: 30px;">{{ $text ?: '-' }}</div>
                    <div style="margin-top: 5px; padding-top: 4px; border-top: 1px solid #e2e8f0;">
                        @include('pdf.partials.meta', ['body' => true, 'rows' => [
                            'PIC' => $pic ?: ($department->auditee ?: '-'),
                            'Target selesai' => $due?->translatedFormat('d F Y') ?? '-',
                        ]])
                    </div>
                </div>
            </div>
        @endforeach

        <div class="section">
            <div class="section-title">E. Verifikasi efektivitas &amp; status CAR<div class="section-hint">Diisi auditor</div></div>
            <div class="section-body">
                <div>{{ $action?->verification_note ?: 'Menunggu verifikasi tindak lanjut.' }}</div>
                <div style="margin-top: 4px;"><b>Status CAR:</b> <span class="pill {{ ($action?->status ?? \App\Enums\CarStatus::Open)->value }}">{{ ($action?->status ?? \App\Enums\CarStatus::Open)->label() }}</span></div>
            </div>
        </div>

        <table class="signatures" style="margin-top: 14px;">
            <tr>
                <td>Auditor,<div class="sign-space"></div><b>{{ $department->auditor ?: '' }}</b><div class="sign-line"></div><span class="muted">{{ $department->auditor_position }}</span></td>
                <td>Auditee,<div class="sign-space"></div><b>{{ $department->auditee ?: '' }}</b><div class="sign-line"></div><span class="muted">{{ $department->auditee_position }}</span></td>
            </tr>
        </table>

        @unless ($loop->last)
            <div class="page-break"></div>
        @endunless
    @empty
        @include('pdf.partials.kop', [
            'kicker' => 'Corrective Action Request (CAR)',
            'title' => 'Dokumen Tindakan Korektif & Perbaikan',
            'meta' => ['Client' => $audit->company->name],
            'logo' => $logo,
        ])
        <p class="muted">Tidak ada temuan Tidak Sesuai pada audit ini, sehingga tidak ada CAR yang diterbitkan.</p>
    @endforelse
@endsection
