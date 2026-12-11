{{-- Menampilkan isi satu log. Variabel: $log (App\Models\LogAktivitas) --}}
@php
    $label = \App\Models\LogAktivitas::LABEL;
    $fmt = function ($field, $nilai) {
        if ($nilai === null || $nilai === '') {
            return '—';
        }
        return in_array($field, ['harga_beli', 'harga_jual'], true)
            ? 'Rp ' . number_format((float) $nilai, 0, ',', '.')
            : $nilai;
    };
@endphp

@if($log->perubahan)
    @foreach($log->perubahan as $field => $v)
        <div class="small">
            <span class="text-secondary">{{ $label[$field] ?? $field }}:</span>
            <span class="text-decoration-line-through text-danger">{{ $fmt($field, $v['lama'] ?? null) }}</span>
            →
            <span class="fw-semibold text-success">{{ $fmt($field, $v['baru'] ?? null) }}</span>
        </div>
    @endforeach
@else
    <span class="small text-secondary">{{ $log->keterangan ?? '-' }}</span>
@endif
