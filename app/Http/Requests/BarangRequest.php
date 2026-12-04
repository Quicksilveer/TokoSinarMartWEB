<?php

namespace App\Http\Requests;

use App\Models\Barang;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validasi tambah/ubah barang. Harga jual, stok minimum, dan izin harga jual di bawah
 * harga beli hanya boleh diisi pemilik (P1, aturan 1 & 8).
 */
class BarangRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isPemilik = $this->user()->isPemilik();
        $isTambah = $this->route('barang') === null;

        return [
            'kode' => $isTambah
                ? ['required', 'string', 'max:20', 'alpha_dash', Rule::unique('barang', 'kode')]
                : ['prohibited'],
            'nama' => ['required', 'string', 'max:255'],
            'kategori' => ['required', 'string', 'max:50'],
            'satuan' => ['required', 'string', 'max:20'],
            'harga_beli' => ['required', 'integer', 'min:1', 'max:100000000'],
            'harga_jual' => $isPemilik ? ['required', 'integer', 'min:1', 'max:100000000'] : ['prohibited'],
            'stok_minimum' => $isPemilik ? ['required', 'integer', 'min:0', 'max:100000'] : ['prohibited'],
            'harga_di_bawah_beli_disetujui' => $isPemilik ? ['boolean'] : ['prohibited'],
            'stok' => $isTambah ? ['required', 'integer', 'min:0', 'max:100000'] : ['prohibited'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var Barang|null $barang */
                $barang = $this->route('barang');
                $hargaBeli = $this->integer('harga_beli');
                $hargaJual = $this->user()->isPemilik()
                    ? $this->integer('harga_jual')
                    : ($barang?->harga_jual ?? $hargaBeli);
                $disetujui = $this->user()->isPemilik()
                    ? $this->boolean('harga_di_bawah_beli_disetujui')
                    : (bool) $barang?->harga_di_bawah_beli_disetujui;

                if ($hargaJual < $hargaBeli && ! $disetujui) {
                    $validator->errors()->add('harga_jual', $this->user()->isPemilik()
                        ? 'Harga jual lebih rendah dari harga beli. Centang persetujuan pemilik bila memang disengaja.'
                        : 'Harga beli melebihi harga jual saat ini. Minta pemilik menyesuaikan harga jual terlebih dahulu.');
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
            'kode' => 'kode barang',
            'harga_beli' => 'harga beli',
            'harga_jual' => 'harga jual',
            'stok_minimum' => 'stok minimum',
            'stok' => 'stok awal',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode.unique' => 'Kode barcode sudah digunakan',
            'harga_jual.prohibited' => 'Harga jual hanya bisa diatur pemilik.',
            'stok_minimum.prohibited' => 'Stok minimum hanya bisa diatur pemilik.',
            'stok.prohibited' => 'Stok tidak bisa diubah langsung. Pakai menu barang masuk atau retur.',
        ];
    }
}
