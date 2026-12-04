@props(['status'])

<x-lencana :nada="match ($status) {
    \App\Enums\StatusVerifikasi::Menunggu => 'peringatan',
    \App\Enums\StatusVerifikasi::Disetujui => 'baik',
    \App\Enums\StatusVerifikasi::Ditolak => 'bahaya',
}">{{ $status->label() }}</x-lencana>
