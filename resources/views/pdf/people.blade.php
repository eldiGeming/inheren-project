{{-- Daftar Auditee / Daftar Auditor, exported from the matching card on Identitas Audit. Expects $role and $departments. --}}
@extends('pdf.layout')

@section('content')
    @include('pdf.partials.kop', [
        'kicker' => 'Identitas audit',
        'title' => $documentTitle,
        'meta' => [
            'Client' => $audit->company->name,
            'No. audit' => $audit->audit_number ?: '-',
            'Tanggal audit' => $audit->audit_date?->translatedFormat('d F Y') ?? '-',
        ],
        'logo' => $logo,
    ])

    <table class="grid">
        <thead>
            <tr>
                <th class="c" style="width: 22px;">No</th>
                <th style="width: 24%;">Departemen</th>
                <th>Nama {{ $role }}</th>
                <th style="width: 22%;">Jabatan</th>
                <th style="width: 112px;">Tanggal</th>
                <th class="c" style="width: 40px;">Jam</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($departments as $department)
                <tr>
                    <td class="c b">{{ $loop->iteration }}</td>
                    <td class="b navy">{{ $department->displayName() }}</td>
                    <td>{{ $department->{$role} ?: '-' }}</td>
                    <td>{{ $department->{$role.'_position'} ?: '-' }}</td>
                    <td>{{ $department->{$role.'_date'}?->translatedFormat('d F Y') ?? '-' }}</td>
                    <td class="c">{{ $department->timeOf($role) ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="c muted">Belum ada departemen.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
