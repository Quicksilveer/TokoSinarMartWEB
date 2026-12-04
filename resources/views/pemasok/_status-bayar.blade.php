@if ($penerimaan->status_bayar === \App\Enums\StatusBayar::Tunai || $penerimaan->dibayar_pada)
    <x-lencana nada="baik">Lunas{{ $penerimaan->dibayar_pada ? ' '.$penerimaan->dibayar_pada->format('d/m/Y') : '' }}</x-lencana>
@else
    <x-lencana nada="peringatan">Utang</x-lencana>
    @if ($penerimaan->jatuh_tempo)<span class="text-xs">jatuh tempo {{ $penerimaan->jatuh_tempo->format('d/m/Y') }}</span>@endif
@endif
