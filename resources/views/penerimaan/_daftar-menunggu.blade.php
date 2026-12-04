@if ($penerimaanMenunggu->isEmpty())
    <p class="text-sm text-neutral-500">Tidak ada barang masuk yang perlu dicek.</p>
@else
    <ul class="divide-y divide-neutral-100">
        @foreach ($penerimaanMenunggu as $penerimaan)
            <li class="py-2 text-sm">
                <a href="{{ route('penerimaan.show', $penerimaan) }}" class="flex items-center justify-between gap-2 hover:underline">
                    <span class="font-medium">{{ $penerimaan->no_faktur }} · {{ $penerimaan->pemasok->nama }}</span>
                    <x-status-verifikasi :status="$penerimaan->status_verifikasi" />
                </a>
                <p class="text-xs text-neutral-500">
                    @foreach ($penerimaan->detail as $detail)
                        {{ $detail->barang->nama }}: faktur {{ $detail->jumlah_faktur }}, baik {{ $detail->jumlah_baik }}, rusak {{ $detail->jumlah_rusak }}@if (! $loop->last); @endif
                    @endforeach
                </p>
            </li>
        @endforeach
    </ul>
@endif
