<?php

namespace App\Http\Requests;

use App\Enums\StatusBayar;
use App\Enums\StatusPesanan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Pencatatan penerimaan barang oleh admin gudang (P2, Tugas 3).
 */
class PenerimaanRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'no_faktur' => ['required', 'string', 'max:50', Rule::unique('penerimaan', 'no_faktur')],
            'pemasok_id' => ['required', 'integer', Rule::exists('pemasok', 'id')],
            'pesanan_pembelian_id' => ['nullable', 'integer', Rule::exists('pesanan_pembelian', 'id')->where('pemasok_id', $this->integer('pemasok_id'))->where('status', StatusPesanan::MenungguPenerimaan->value)],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'status_bayar' => ['required', Rule::enum(StatusBayar::class)],
            'jatuh_tempo' => ['nullable', 'date', 'after_or_equal:tanggal'],
            'item' => ['required', 'array', 'min:1'],
            'item.*.kode_barang' => ['required', 'distinct', Rule::exists('barang', 'kode')->where('aktif', true)],
            'item.*.jumlah_faktur' => ['required', 'integer', 'min:1', 'max:100000'],
            'item.*.jumlah_baik' => ['required', 'integer', 'min:0'],
            'item.*.jumlah_rusak' => ['required', 'integer', 'min:0'],
            'item.*.catatan' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                foreach ($this->input('item', []) as $indeks => $item) {
                    $baik = (int) ($item['jumlah_baik'] ?? 0);
                    $rusak = (int) ($item['jumlah_rusak'] ?? 0);
                    $faktur = (int) ($item['jumlah_faktur'] ?? 0);

                    if ($baik + $rusak > $faktur) {
                        $validator->errors()->add("item.{$indeks}.jumlah_baik", 'Baris '.($indeks + 1).": barang bagus + rusak ({$baik} + {$rusak}) lebih banyak dari faktur ({$faktur}).");
                    }

                    if (($rusak > 0 || $baik + $rusak < $faktur) && blank($item['catatan'] ?? null)) {
                        $validator->errors()->add("item.{$indeks}.catatan", 'Baris '.($indeks + 1).': tulis catatan kondisinya, karena ada barang rusak atau kurang.');
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'no_faktur' => 'nomor faktur',
            'pemasok_id' => 'pemasok',
            'pesanan_pembelian_id' => 'nomor PO',
            'status_bayar' => 'status bayar',
            'jatuh_tempo' => 'jatuh tempo',
            'item' => 'daftar barang',
            'item.*.kode_barang' => 'barang',
            'item.*.jumlah_faktur' => 'jumlah faktur',
            'item.*.jumlah_baik' => 'jumlah baik',
            'item.*.jumlah_rusak' => 'jumlah rusak',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'no_faktur.unique' => 'Nomor faktur ini sudah pernah dicatat.',
            'pesanan_pembelian_id.exists' => 'Pesanan ini tidak ditemukan, sudah diterima, atau bukan dari pemasok yang dipilih.',
        ];
    }
}
