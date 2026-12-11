{{-- Dipakai di barang/show.blade.php. Variabel: $barang, $log (10 log terakhir) --}}
<div class="card mt-3">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <span class="fw-bold">Riwayat Perubahan Data</span>
        <a href="{{ route('log.index', ['barang_id' => $barang->id]) }}" class="btn btn-sm btn-outline-secondary">Lihat Semua</a>
    </div>

    @if($log->isEmpty())
        <div class="text-center text-secondary py-4 small">Belum ada perubahan data</div>
    @else
        <ul class="list-group list-group-flush">
            @foreach($log as $l)
            <li class="list-group-item">
                <div class="d-flex justify-content-between gap-2">
                    <span class="small fw-semibold">{{ ucfirst($l->aksi) }}</span>
                    <span class="small text-secondary text-nowrap">
                        {{ $l->created_at->format('d M Y H:i') }} · {{ $l->user->name ?? '-' }}
                    </span>
                </div>
                @include('log.perubahan', ['log' => $l])
            </li>
            @endforeach
        </ul>
    @endif
</div>
