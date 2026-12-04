<?php

namespace App\Http\Controllers\Kasir;

use App\Enums\MetodeBayar;
use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\JejakPerubahan;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\KelolaShift;
use App\Services\SimpanTransaksi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Layar kasir (P3 & P4): pindai/cari barang, ubah jumlah, bayar, dan cetak struk.
 */
class TransaksiKasirController extends Controller
{
    public function __construct(private KelolaShift $kelolaShift) {}

    public function index(Request $request): View|RedirectResponse
    {
        $shift = $this->kelolaShift->shiftTerbuka($request->user());

        $daftarTransaksi = Transaksi::query()
            ->whereHas('shift', fn ($query) => $query->where('kasir_id', $request->user()->id))
            ->latest('waktu')
            ->paginate(20);

        return view('kasir.transaksi-index', ['daftarTransaksi' => $daftarTransaksi, 'shift' => $shift]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $shift = $this->kelolaShift->shiftTerbuka($request->user());

        if (! $shift) {
            return redirect()->route('kasir.shift')->with('status', 'Buka shift dulu sebelum mulai jualan.');
        }

        return view('kasir.transaksi-create', [
            'shift' => $shift,
            'daftarBarang' => Barang::query()->where('aktif', true)->orderBy('nama')->get(['kode', 'nama', 'harga_jual', 'stok', 'satuan']),
            'kunciIdempoten' => (string) Str::uuid(),
        ]);
    }

    public function store(Request $request, SimpanTransaksi $simpanTransaksi): RedirectResponse
    {
        $validated = $request->validate([
            'kunci_idempoten' => ['required', 'uuid'],
            'item' => ['required', 'array', 'min:1'],
            'item.*.kode_barang' => ['required', 'string', 'max:30'],
            'item.*.jumlah' => ['required', 'integer', 'min:1', 'max:10000'],
            'metode_bayar' => ['required', Rule::enum(MetodeBayar::class)],
            'nominal_bayar' => ['nullable', 'required_if:metode_bayar,tunai', 'integer', 'min:0', 'max:100000000'],
            'referensi_bayar' => ['nullable', 'string', 'max:100'],
            'diskon_khusus' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'otorisasi_username' => ['nullable', 'required_unless:diskon_khusus,0,null', 'string', 'max:50'],
            'otorisasi_password' => ['nullable', 'required_unless:diskon_khusus,0,null', 'string'],
        ], [
            'otorisasi_username.required_unless' => 'Diskon khusus butuh izin pemilik. Minta pemilik mengisi username dan password-nya.',
            'otorisasi_password.required_unless' => 'Password pemilik belum diisi.',
            'item.required' => 'Keranjang masih kosong.',
            'nominal_bayar.required_if' => 'Isi dulu jumlah uang tunai yang diterima.',
        ]);

        $shift = $this->kelolaShift->shiftTerbuka($request->user());

        if (! $shift) {
            return redirect()->route('kasir.shift')->with('status', 'Shift belum dibuka.');
        }

        $diskonKhusus = (int) ($validated['diskon_khusus'] ?? 0);
        $pemberiDiskon = $diskonKhusus > 0 ? $this->pemilikYangMengizinkan($validated) : null;

        ['transaksi' => $transaksi, 'baru' => $baru] = $simpanTransaksi->simpan(
            $shift,
            array_values($validated['item']),
            MetodeBayar::from($validated['metode_bayar']),
            (int) ($validated['nominal_bayar'] ?? 0),
            $validated['kunci_idempoten'],
            $validated['referensi_bayar'] ?? null,
            diskonKhusus: $diskonKhusus,
        );

        if ($baru && $pemberiDiskon) {
            JejakPerubahan::create([
                'waktu' => now(),
                'pengguna_id' => $pemberiDiskon->id,
                'tabel' => 'transaksi',
                'aksi' => 'diskon_khusus',
                'nilai_baru' => ['no_transaksi' => $transaksi->no_transaksi, 'diskon_khusus' => $diskonKhusus, 'kasir' => $request->user()->username],
                'alasan' => 'Diskon khusus diizinkan pemilik di kasir',
            ]);
        }

        return redirect()->route('kasir.transaksi.struk', $transaksi)
            ->with('status', $baru ? 'Pembayaran berhasil. Transaksi '.$transaksi->no_transaksi.' tersimpan.' : 'Transaksi ini sudah tersimpan tadi, jadi tidak dicatat dua kali.');
    }

    /**
     * Diskon selain 5% otomatis hanya boleh diberikan pemilik (aturan 3).
     *
     * @param  array<string, mixed>  $validated
     */
    private function pemilikYangMengizinkan(array $validated): User
    {
        $pemilik = User::query()
            ->where('username', $validated['otorisasi_username'])
            ->where('peran', Peran::Pemilik)
            ->where('aktif', true)
            ->first();

        if (! $pemilik || ! Auth::getProvider()->validateCredentials($pemilik, ['password' => $validated['otorisasi_password']])) {
            throw ValidationException::withMessages(['otorisasi_username' => 'Izin ditolak. Username atau password pemilik salah.']);
        }

        return $pemilik;
    }

    public function struk(Request $request, Transaksi $transaksi): View
    {
        $transaksi->load(['detail.barang', 'shift.kasir']);

        abort_unless($transaksi->shift->kasir_id === $request->user()->id || $request->user()->isPemilik(), 403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk membuka modul ini');

        return view('kasir.struk', ['transaksi' => $transaksi]);
    }
}
