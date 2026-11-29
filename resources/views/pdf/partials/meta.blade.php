{{--
    "Label : value" rows with every colon in one column, like a typed form. Expects $rows (label => plain text).
    Optional $body = true for use inside a section (bold label, normal value) instead of the kop style.
--}}
<table class="meta {{ ($body ?? false) ? 'meta-body' : '' }}">
    @foreach ($rows as $label => $value)
        <tr>
            <td class="meta-k">{{ $label }}</td>
            <td class="meta-sep">:</td>
            <td class="meta-v">{{ $value }}</td>
        </tr>
    @endforeach
</table>
