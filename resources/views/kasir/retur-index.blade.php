<x-layouts.app judul="Retur pembeli">
    <x-slot:aksi>
        <a href="{{ route('kasir.retur.create') }}" class="tombol tombol-utama">Ajukan retur</a>
    </x-slot:aksi>

    <div class="kartu overflow-x-auto p-0">
        <table class="tabel">
            <thead><tr><th>No. retur</th><th>Tanggal</th><th>No. transaksi</th><th>Barang</th><th class="text-right">Jumlah</th><th>Alasan</th><th>Tindakan</th><th class="text-right">Pengembalian</th><th>Status</th></tr></thead>
            <tbody class="divide-y divide-neutral-100">
                @forelse ($daftarRetur as $retur)
                    <tr>
                        <td class="font-medium">{{ $retur->no_retur }}</td>
                        <td>{{ $retur->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                        <td>{{ $retur->transaksi->no_transaksi }}</td>
                        <td>{{ $retur->barang->nama }}</td>
                        <td class="text-right tabular-nums">{{ $retur->jumlah }}</td>
                        <td>{{ $retur->alasan }}</td>
                        <td>{{ $retur->tindakan === 'uang_kembali' ? 'Kembali uang' : 'Tukar barang' }}</td>
                        <td class="text-right tabular-nums">@rupiah($retur->nilai_pengembalian)</td>
                        <td><x-status-verifikasi :status="$retur->status" /></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-neutral-500">Belum ada retur.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="text-xs text-neutral-500">Kalau retur sudah disetujui pemilik, serahkan uang atau barang penggantinya ke pembeli.</p>
    {{ $daftarRetur->links() }}
</x-layouts.app>
