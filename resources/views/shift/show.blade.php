<x-layouts.app :judul="'Tutup shift '.$shift->kasir->nama">
    <p class="flex flex-wrap items-center gap-2 text-sm text-neutral-500">
        {{ $shift->waktu_buka->translatedFormat('l, d F Y H:i') }} - {{ $shift->waktu_tutup?->format('H:i') ?? 'belum ditutup' }}
        @if ($shift->terkunci)<x-lencana>Terkunci - rekap tidak dapat diubah</x-lencana>@else<x-lencana nada="info">Shift masih terbuka</x-lencana>@endif
    </p>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="kartu">
            <h2 class="mb-3 font-semibold text-neutral-900">Rekap kas</h2>
            <dl class="divide-y divide-neutral-100 text-sm">
                <div class="flex justify-between py-2"><dt>Modal awal</dt><dd class="tabular-nums">@rupiah($shift->modal_awal)</dd></div>
                @foreach (\App\Enums\MetodeBayar::cases() as $metode)
                    <div class="flex justify-between py-2"><dt>Penjualan {{ $metode->label() }}</dt><dd class="tabular-nums">@rupiah($ringkasan['penjualan_per_metode'][$metode->value])</dd></div>
                @endforeach
                <div class="flex justify-between py-2"><dt>Jumlah transaksi</dt><dd class="tabular-nums">{{ $ringkasan['jumlah_transaksi'] }}</dd></div>
                <div class="flex justify-between py-2 font-medium"><dt>Uang seharusnya (modal + tunai)</dt><dd class="tabular-nums">@rupiah($ringkasan['uang_seharusnya'])</dd></div>
                @if ($shift->uang_fisik !== null)
                    <div class="flex justify-between py-2 font-medium"><dt>Uang fisik di laci</dt><dd class="tabular-nums">@rupiah($shift->uang_fisik)</dd></div>
                    <div class="flex justify-between py-2 font-semibold"><dt>Selisih</dt>
                        <dd @class(['tabular-nums', 'text-black' => $ringkasan['selisih'] !== 0])>@rupiah($ringkasan['selisih'])</dd>
                    </div>
                @else
                    <div class="flex justify-between py-2 text-neutral-500"><dt>Uang fisik di laci</dt><dd>belum dihitung</dd></div>
                @endif
            </dl>
        </section>

        <section class="kartu space-y-4">
            <h2 class="font-semibold text-neutral-900">Yang perlu dicek</h2>

            @if ($ringkasan['transaksi_diduga_duplikat'] !== [])
                <div class="rounded-lg border border-neutral-200 bg-neutral-50 p-3 text-sm text-black">
                    <p class="font-medium">Transaksi dobel: {{ implode(', ', $ringkasan['transaksi_diduga_duplikat']) }}</p>
                    <p>Tunai dari transaksi tersebut (@rupiah($ringkasan['tunai_diduga_duplikat'])) kemungkinan tidak pernah masuk laci.</p>
                    @if ($shift->uang_fisik !== null)
                        <dl class="mt-2 space-y-1">
                            <div class="flex justify-between"><dt>Seharusnya, tanpa transaksi dobel</dt><dd class="tabular-nums">@rupiah($ringkasan['uang_seharusnya_tanpa_duplikat'])</dd></div>
                            <div class="flex justify-between font-semibold"><dt>Selisih tanpa transaksi dobel</dt><dd class="tabular-nums">@rupiah($ringkasan['selisih_tanpa_duplikat'])</dd></div>
                        </dl>
                    @endif
                </div>
            @endif

            <div>
                <p class="label">Catatan kasir yang perlu ditanyakan</p>
                @if ($shift->catatan_klarifikasi)
                    <p class="rounded-lg border border-neutral-200 bg-neutral-50 p-3 text-sm text-black">{{ $shift->catatan_klarifikasi }}</p>
                @else
                    <p class="text-sm text-neutral-500">Tidak ada catatan.</p>
                @endif
            </div>

            <div>
                <p class="label">Koreksi kas (uang keluar dari laci)</p>
                @forelse ($shift->pengeluaranKas as $pengeluaran)
                    <div class="mb-2 rounded-lg border border-neutral-200 p-3 text-sm">
                        <div class="flex justify-between gap-2">
                            <span>@rupiah($pengeluaran->nominal), {{ $pengeluaran->keperluan }}</span>
                            <x-status-verifikasi :status="$pengeluaran->status" />
                        </div>
                        @if ($pengeluaran->alasan_keputusan)
                            <p class="mt-1 text-xs text-neutral-500">Keputusan {{ $pengeluaran->pemutus?->nama }}: {{ $pengeluaran->alasan_keputusan }}</p>
                        @endif
                        @if ($pengeluaran->status === \App\Enums\StatusVerifikasi::Menunggu)
                            <form method="POST" action="{{ route('pengeluaran.putuskan', $pengeluaran) }}" class="mt-2 flex flex-wrap items-end gap-2">
                                @csrf
                                <input aria-label="Alasan keputusan" name="alasan" required class="isian grow" placeholder="Klarifikasi: waktu, tujuan, izin">
                                <button name="keputusan" value="disetujui" class="tombol tombol-hijau px-3 py-1.5">Setujui</button>
                                <button name="keputusan" value="ditolak" class="tombol tombol-merah px-3 py-1.5">Tolak</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-neutral-500">Tidak ada koreksi kas.</p>
                @endforelse
            </div>

            @if ($shift->uang_fisik !== null)
                <dl class="rounded-lg bg-neutral-50 p-3 text-sm">
                    <div class="flex justify-between"><dt>Seharusnya, setelah koreksi kas</dt><dd class="tabular-nums">@rupiah($ringkasan['uang_seharusnya_rekonsiliasi'])</dd></div>
                    <div class="flex justify-between font-semibold"><dt>Selisih akhir</dt><dd @class(['tabular-nums', 'text-black' => $ringkasan['selisih_rekonsiliasi'] !== 0, 'text-black' => $ringkasan['selisih_rekonsiliasi'] === 0])>@rupiah($ringkasan['selisih_rekonsiliasi'])</dd></div>
                    <p class="mt-1 text-xs text-neutral-500">Uang di laci dibanding modal + jualan tunai, tanpa transaksi dobel dan setelah koreksi kas yang disetujui.</p>
                </dl>
                @if ($ringkasan['selisih_rekonsiliasi'] === 0)
                    <x-lencana nada="baik">Kas sudah cocok</x-lencana>
                @elseif ($ringkasan['pengeluaran_menunggu'])
                    <p class="text-sm text-black">Ada pengeluaran kas @rupiah($ringkasan['pengeluaran_menunggu']) yang menunggu klarifikasi dan persetujuan pemilik.</p>
                @endif
            @endif
        </section>
    </div>

    <section class="kartu overflow-x-auto p-0">
        <h2 class="px-5 pt-5 font-semibold text-neutral-900">Transaksi pada shift ini</h2>
        <table class="tabel mt-3">
            <thead><tr><th>No. transaksi</th><th>Waktu</th><th>Metode</th><th class="text-right">Total</th><th>Status</th></tr></thead>
            <tbody class="divide-y divide-neutral-100">
                @foreach ($shift->transaksi as $transaksi)
                    <tr>
                        <td><a class="underline" href="{{ route('transaksi.show', $transaksi) }}">{{ $transaksi->no_transaksi }}</a></td>
                        <td>{{ $transaksi->waktu->format('H:i:s') }}</td>
                        <td>{{ $transaksi->metode_bayar->label() }}</td>
                        <td class="text-right tabular-nums">@rupiah($transaksi->total)</td>
                        <td class="space-x-1">
                            <span>{{ $transaksi->status->label() }}</span>
                            @if (in_array($transaksi->no_transaksi, $ringkasan['transaksi_diduga_duplikat'], true))
                                <x-lencana nada="bahaya">diduga dobel</x-lencana>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
</x-layouts.app>
