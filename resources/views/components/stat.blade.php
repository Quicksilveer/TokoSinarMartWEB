@props(['label', 'nilai', 'keterangan' => null, 'nada' => 'netral', 'tautan' => null])

<div {{ $attributes->class(['border bg-white p-4 text-black', 'border-2 border-black' => in_array($nada, ['bahaya', 'peringatan'], true), 'border-neutral-400' => ! in_array($nada, ['bahaya', 'peringatan'], true)]) }}>
    <p class="text-sm">{{ $label }}</p>
    <p class="mt-1 text-2xl font-bold">{{ $nilai }}</p>
    @if ($keterangan || $tautan)
        <p class="mt-1 text-xs text-neutral-600">
            {{ $keterangan }}
            @if ($tautan)
                <a href="{{ $tautan }}" class="text-black underline">Lihat</a>
            @endif
        </p>
    @endif
</div>
