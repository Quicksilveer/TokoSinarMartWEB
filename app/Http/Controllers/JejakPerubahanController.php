<?php

namespace App\Http\Controllers;

use App\Models\JejakPerubahan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JejakPerubahanController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate(['tabel' => ['nullable', 'string', 'max:50']]);

        return view('jejak.index', [
            'daftarJejak' => JejakPerubahan::query()
                ->with('pengguna')
                ->when($validated['tabel'] ?? null, fn ($query, string $tabel) => $query->where('tabel', $tabel))
                ->latest('waktu')
                ->latest('id')
                ->paginate(30)
                ->withQueryString(),
            'daftarTabel' => JejakPerubahan::query()->distinct()->orderBy('tabel')->pluck('tabel'),
            'tabel' => $validated['tabel'] ?? null,
        ]);
    }
}
