<?php

namespace App\Http\Controllers;

use App\Enums\StatusVerifikasi;
use App\Models\Retur;
use App\Services\PersetujuanRetur;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Nota retur dan persetujuan pemilik (P5).
 */
class ReturController extends Controller
{
    public function __construct(private PersetujuanRetur $persetujuan) {}

    public function index(Request $request): View
    {
        $validated = $request->validate(['status' => ['nullable', Rule::enum(StatusVerifikasi::class)]]);

        $daftarRetur = Retur::query()
            ->with(['transaksi', 'barang', 'penyetuju'])
            ->when($validated['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('retur.index', ['daftarRetur' => $daftarRetur, 'status' => $validated['status'] ?? null]);
    }

    public function show(Retur $retur): View
    {
        $retur->load(['transaksi.detail.barang', 'transaksi.shift.kasir', 'barang', 'penyetuju']);

        return view('retur.show', [
            'retur' => $retur,
            'returSeStruk' => Retur::query()->with('barang')->where('transaksi_id', $retur->transaksi_id)->orderBy('id')->get(),
        ]);
    }

    public function setujui(Request $request, Retur $retur): RedirectResponse
    {
        $validated = $request->validate([
            'layak_jual' => ['required', 'boolean'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $this->persetujuan->setujui($retur, $request->user(), (bool) $validated['layak_jual'], $validated['catatan'] ?? null);

        return redirect()->route('retur.show', $retur)->with('status', $validated['layak_jual']
            ? 'Retur disetujui. Barangnya masih bagus, jadi masuk lagi ke stok.'
            : 'Retur disetujui. Barangnya rusak, jadi dicatat di daftar barang rusak.');
    }

    /**
     * Pembeli yang meretur beberapa barang dari satu struk cukup disetujui sekali.
     */
    public function setujuiSemua(Request $request, Retur $retur): RedirectResponse
    {
        $validated = $request->validate(['catatan' => ['nullable', 'string', 'max:500']]);

        $jumlah = $this->persetujuan->setujuiSemuaDariStruk($retur, $request->user(), $validated['catatan'] ?? null);

        return redirect()->route('retur.show', $retur)->with('status', "{$jumlah} barang retur dari struk ini sudah disetujui sekaligus.");
    }

    public function tolak(Request $request, Retur $retur): RedirectResponse
    {
        $validated = $request->validate(['alasan' => ['required', 'string', 'max:500']]);

        $this->persetujuan->tolak($retur, $request->user(), $validated['alasan']);

        return redirect()->route('retur.show', $retur)->with('status', 'Retur ditolak.');
    }
}
