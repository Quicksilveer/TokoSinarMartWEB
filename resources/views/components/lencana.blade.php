@props(['nada' => 'netral'])

<span {{ $attributes->class([
    'inline-block rounded px-2 py-0.5 text-xs',
    'bg-black text-white' => $nada === 'bahaya',
    'border border-black bg-white font-bold text-black' => $nada === 'peringatan',
    'border border-neutral-400 bg-white text-black' => in_array($nada, ['baik', 'info'], true),
    'bg-neutral-200 text-black' => $nada === 'netral',
]) }}>{{ $slot }}</span>
