<x-layouts.app judul="Riwayat perubahan">
    <form method="GET" class="flex items-end gap-3">
        <div>
            <label for="tabel" class="label">Tabel</label>
            <select id="tabel" name="tabel" class="isian">
                <option value="">Semua</option>
                @foreach ($daftarTabel as $namaTabel)
                    <option value="{{ $namaTabel }}" @selected($tabel === $namaTabel)>{{ $namaTabel }}</option>
                @endforeach
            </select>
        </div>
        <button class="tombol tombol-sekunder">Terapkan</button>
    </form>

    <div class="kartu overflow-x-auto p-0">
        <table class="tabel">
            <thead><tr><th>Waktu</th><th>Pengguna</th><th>Tabel</th><th>Aksi</th><th>Nilai lama</th><th>Nilai baru</th><th>Alasan</th></tr></thead>
            <tbody class="divide-y divide-neutral-100">
                @forelse ($daftarJejak as $entri)
                    <tr>
                        <td class="whitespace-nowrap">{{ $entri->waktu->format('d/m/Y H:i:s') }}</td>
                        <td>{{ $entri->pengguna?->nama ?? 'Sistem' }}</td>
                        <td>{{ $entri->tabel }}</td>
                        <td><x-lencana nada="info">{{ $entri->aksi }}</x-lencana></td>
                        <td class="max-w-xs font-mono text-xs break-all text-neutral-500">{{ $entri->tampilkanNilai('nilai_lama') }}</td>
                        <td class="max-w-xs font-mono text-xs break-all">{{ $entri->tampilkanNilai('nilai_baru') }}</td>
                        <td>{{ $entri->alasan ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-neutral-500">Belum ada jejak perubahan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $daftarJejak->links() }}
</x-layouts.app>
