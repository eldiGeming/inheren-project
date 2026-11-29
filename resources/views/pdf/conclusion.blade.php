@extends('pdf.layout')

@section('content')
    @include('pdf.partials.kop', [
        'kicker' => 'Laporan eksekutif hasil audit internal',
        'title' => 'Kesimpulan Audit Internal',
        'meta' => [
            'Client' => $audit->company->name,
            'No. audit' => $audit->audit_number ?: '-',
            'Tanggal' => $audit->audit_date?->translatedFormat('d F Y') ?? '-',
        ],
        'logo' => $logo,
    ])

    @include('pdf.partials.meta', ['body' => true, 'rows' => [
        'Tujuan audit' => $audit->objective ?: '-',
        'Criteria acuan' => $criteria,
    ]])

    <div class="heading"><span class="num">I</span> Rekapitulasi hasil audit seluruh departemen</div>
    <div class="heading-sub">Kepatuhan keseluruhan {{ $totals['compliance'] }}%</div>
    @include('pdf.partials.recap-table', ['noteHeading' => 'Catatan departemen'])

    <div class="heading"><span class="num">II</span> Daftar CAR &amp; rencana tindakan</div>
    <div class="heading-sub">{{ $findings->count() }} CAR tercatat</div>
    @forelse ($findings as $finding)
        @php
            $item = $finding['item'];
            $action = $finding['action'];
            $severityClass = ['major' => 'major', 'minor' => 'minor', 'observasi' => 'obs'][$finding['severity']->value];
        @endphp
        <div class="section">
            <div class="section-title">
                {{ $finding['number'] }}, {{ $finding['department']->displayName() }}
                <span class="pill {{ $severityClass }}" style="margin-left: 4px;">{{ strtoupper($finding['severity']->label()) }}</span>
                <span class="pill {{ ($action?->status ?? \App\Enums\CarStatus::Open)->value }}" style="margin-left: 2px;">{{ ($action?->status ?? \App\Enums\CarStatus::Open)->label() }}</span>
            </div>
            <div class="section-body">
                @include('pdf.partials.meta', ['body' => true, 'rows' => [
                    'Poin pemeriksaan' => $item->question,
                    'Bukti objektif' => $item->evidence ?: '-',
                    'Akar masalah' => $action?->root_cause ?: '-',
                ]])
                <table style="width: 100%; margin: 3px 0;"><tr>
                    @foreach ([
                        ['C. Tindakan koreksi', $action?->correction, $action?->correction_pic, $action?->correction_due_date],
                        ['D. Tindakan perbaikan', $action?->prevention, $action?->prevention_pic, $action?->prevention_due_date],
                    ] as [$heading, $text, $pic, $due])
                        <td style="width: 50%; vertical-align: top; {{ $loop->first ? 'padding-right: 6px;' : '' }}">
                            <div class="b">{{ $heading }}</div>
                            <div class="pre">{{ $text ?: '-' }}</div>
                            @include('pdf.partials.meta', ['body' => true, 'rows' => [
                                'PIC' => $pic ?: '-',
                                'Target' => $due?->translatedFormat('d M Y') ?? '-',
                            ]])
                        </td>
                    @endforeach
                </tr></table>
                @include('pdf.partials.meta', ['body' => true, 'rows' => [
                    'Verifikasi' => $action?->verification_note ?: 'Menunggu verifikasi tindak lanjut.',
                ]])
            </div>
        </div>
    @empty
        <p class="muted">Tidak ada temuan CAR pada audit ini.</p>
    @endforelse

    <div class="heading"><span class="num">III</span> Pernyataan kesimpulan akhir &amp; rekomendasi tim auditor</div>
    <div class="section"><div class="section-body pre" style="min-height: 50px;">{{ $audit->final_conclusion ?: '-' }}</div></div>

    <table class="signatures">
        <tr>
            <td>Disusun &amp; dilaporkan oleh (lead auditor),<div class="sign-space"></div><div class="sign-line"></div><span class="muted">Ketua tim auditor internal</span></td>
            <td>Diterima &amp; disahkan oleh (manajemen),<div class="sign-space"></div><div class="sign-line"></div><span class="muted">Management representative / pimpinan</span></td>
        </tr>
    </table>
@endsection
