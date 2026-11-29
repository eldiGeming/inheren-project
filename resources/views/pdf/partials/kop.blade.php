{{--
    Expects: $kicker, $title, $meta (label => plain text), $logo (data URI or null), optional $carNumber.
    The logo cell is a table cell, so it is exactly as tall as the title block: its top lines up with the
    kicker and its bottom with the last meta row (No. audit / tanggal).
--}}
<div class="kop">
    <table class="kop-table">
        <tr>
            <td class="kop-text">
                <div class="kicker {{ isset($carNumber) ? 'red' : '' }}">{{ $kicker }}</div>
                <h1>{{ $title }}</h1>
                @include('pdf.partials.meta', ['rows' => $meta])
            </td>
            @isset($carNumber)
                <td class="kop-car">
                    <div class="kicker" style="color: #64748b;">Nomor CAR</div>
                    <div style="font-size: 12pt; font-weight: bold; color: #fff; background: #0f294a; padding: 3px 7px; display: inline-block;">{{ $carNumber }}</div>
                </td>
            @endisset
            <td class="kop-logo">
                @if ($logo)
                    <img src="{{ $logo }}" alt="Logo">
                @else
                    <span class="logo-empty">Logo client</span>
                @endif
            </td>
        </tr>
    </table>
</div>
