@if ($stokMenipis->isEmpty())
    <p class="text-sm text-neutral-500">Semua stok masih aman.</p>
@else
    <ul class="divide-y divide-neutral-100">
        @foreach ($stokMenipis as $barang)
            <li class="flex items-center justify-between py-2 text-sm">
                <span><span class="font-mono text-xs text-neutral-500">{{ $barang->kode }}</span> {{ $barang->nama }}</span>
                <x-lencana nada="bahaya">Stok {{ $barang->stok }} / min. {{ $barang->stok_minimum }}</x-lencana>
            </li>
        @endforeach
    </ul>
@endif
