<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Kategori;
use App\Services\DocxTableExportService;
use App\Services\PdfTableExportService;
use App\Support\LogEditHelper;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BarangController extends Controller
{
    public function index(Request $request): View
    {
        return view('pages.barang', [
            'judul' => 'Barang',
            'data' => $this->filteredQuery($request)->get(),
            'daftarBarang' => Barang::query()->orderBy('nama_barang')->pluck('nama_barang')->unique()->values(),
            'daftarKategori' => Kategori::query()->whereNull('deleted_at')->orderBy('nama_kategori')->pluck('nama_kategori')->unique()->values(),
            'kategori' => Kategori::query()->orderBy('nama_kategori')->get(),
            'kategoriTerpilih' => trim((string) $request->input('kategori_nama', '')),
        ]);
    }

    public function exportDocx(Request $request, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $rows = $this->exportRows($request);

        return $docx->download('Laporan Barang', ['No', 'Tanggal', 'Nama Barang', 'Kategori', 'Baik', 'Kurang Baik', 'Rusak', 'Total'], $rows, 'barang-' . now()->format('Ymd-His'));
    }

    public function exportPdf(Request $request, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        return $pdf->download('Laporan Barang', ['No', 'Tanggal', 'Nama Barang', 'Kategori', 'Baik', 'Kurang Baik', 'Rusak', 'Total'], $this->exportRows($request), 'barang-' . now()->format('Ymd-His'));
    }

    public function tambah(Request $request): RedirectResponse
    {
        return redirect()->route('barang', array_filter([
            'open_form' => 1,
            'kategori_nama' => trim((string) $request->input('kategori_nama', '')),
        ], fn ($value) => filled($value)));
    }

    public function simpan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kategori_nama' => ['required', 'string', 'max:255'],
            'nama_barang' => ['required', 'string', 'max:255'],
            'tanggal' => ['required', 'date_format:Y-m-d H:i'],
            'aksi_lanjut' => ['nullable', 'string'],
        ]);

        $kategori = Kategori::query()
            ->whereNull('deleted_at')
            ->where('nama_kategori', trim($validated['kategori_nama']))
            ->first();

        if (!$kategori) {
            return back()
                ->withInput()
                ->withErrors(['kategori_nama' => 'Kategori tidak ditemukan.']);
        }

        $barang = Barang::create([
            'kategori_id' => $kategori->id,
            'nama_barang' => trim($validated['nama_barang']),
            'created_at' => Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal'], config('app.timezone')),
        ]);

        LogEditHelper::catatAksi([
            'nama_tabel' => 'barang',
            'data_id' => $barang->id,
            'nama_data' => $barang->nama_barang,
            'aksi' => 'CREATE',
            'catatan' => 'Barang baru ditambahkan.',
        ]);

        if (($validated['aksi_lanjut'] ?? '') === 'tambah_stok') {
            return redirect()
                ->route('barang-masuk.tambah', ['barang_nama' => $barang->nama_barang])
                ->with('success', 'Barang berhasil ditambahkan. Silakan lanjut tambah stok.');
        }

        return redirect()->route('barang')->with('success', 'Barang berhasil ditambahkan.');
    }

    public function edit(int $id): View
    {
        return view('pages.barang-edit', [
            'judul' => 'Edit Barang',
            'barang' => Barang::with('kategori')->findOrFail($id),
            'kategori' => Kategori::query()->orderBy('nama_kategori')->get(),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'kategori_nama' => ['required', 'string', 'max:255'],
            'nama_barang' => ['required', 'string', 'max:255'],
            'tanggal' => ['required', 'date_format:Y-m-d H:i'],
        ]);

        $barang = Barang::with('kategori')->findOrFail($id);
        $kategori = Kategori::query()
            ->whereNull('deleted_at')
            ->where('nama_kategori', trim($validated['kategori_nama']))
            ->first();

        if (!$kategori) {
            return back()
                ->withInput()
                ->withErrors(['kategori_nama' => 'Kategori tidak ditemukan.']);
        }

        $namaLama = $barang->nama_barang;
        $kategoriLama = $barang->kategori?->nama_kategori;
        $tanggalLama = optional($barang->created_at)->timezone(config('app.timezone'))->format('d/m/Y H:i');
        $namaBaru = trim($validated['nama_barang']);
        $kategoriBaru = $kategori->nama_kategori;
        $tanggalBaruCarbon = Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal'], config('app.timezone'));
        $tanggalBaru = $tanggalBaruCarbon->format('d/m/Y H:i');

        $barang->update([
            'kategori_id' => $kategori->id,
            'nama_barang' => $namaBaru,
            'created_at' => $tanggalBaruCarbon,
        ]);

        LogEditHelper::catatPerubahan([
            'nama_tabel' => 'barang',
            'data_id' => $barang->id,
            'nama_data' => $namaBaru,
        ], [
            ['kolom' => 'Nama Barang', 'lama' => $namaLama, 'baru' => $namaBaru],
            ['kolom' => 'Kategori', 'lama' => $kategoriLama, 'baru' => $kategoriBaru],
            ['kolom' => 'Tanggal', 'lama' => $tanggalLama, 'baru' => $tanggalBaru],
        ]);

        return redirect()->route('barang')->with('success', 'Barang berhasil diperbarui.');
    }

    public function hapus(int $id): RedirectResponse
    {
        $barang = Barang::findOrFail($id);
        $namaBarang = $barang->nama_barang;
        $barang->delete();

        LogEditHelper::catatAksi([
            'nama_tabel' => 'barang',
            'data_id' => $barang->id,
            'nama_data' => $namaBarang,
            'aksi' => 'DELETE',
        ]);

        return redirect()->route('barang')->with('success', 'Barang berhasil dihapus.');
    }

    public function pulihkan(int $id): RedirectResponse
    {
        $barang = Barang::onlyTrashed()->findOrFail($id);
        $barang->restore();

        LogEditHelper::catatAksi([
            'nama_tabel' => 'barang',
            'data_id' => $barang->id,
            'nama_data' => $barang->nama_barang,
            'aksi' => 'RESTORE',
        ]);

        return redirect()->route('barang')->with('success', 'Barang berhasil dipulihkan.');
    }

    private function exportRows(Request $request): array
    {
        return $this->filteredQuery($request)->get()->map(function (Barang $barang, int $index) {
            return [
                $index + 1,
                optional($barang->created_at)->format('d/m/Y H:i'),
                $barang->nama_barang,
                $barang->kategori?->nama_kategori ?? '-',
                $barang->stok_baik,
                $barang->stok_kurang_baik,
                $barang->stok_rusak,
                $barang->total_stok,
            ];
        })->all();
    }

    private function filteredQuery(Request $request)
    {
        $stokJenis = in_array($request->get('stok_jenis'), ['stok_baik', 'stok_kurang_baik', 'stok_rusak'], true)
            ? $request->get('stok_jenis')
            : 'semua';

        $sortDirection = $request->get('arah', 'asc') === 'desc' ? 'desc' : 'asc';
        $manualStokSort = $request->has('arah') || $request->get('stok_jenis') === 'stok_baik' || $request->get('stok_jenis') === 'stok_kurang_baik' || $request->get('stok_jenis') === 'stok_rusak';
        $totalStokExpression = '(stok_baik + stok_kurang_baik + stok_rusak)';

        $query = Barang::query()
            ->with('kategori')
            ->select('barang.*')
            ->selectRaw($totalStokExpression . ' as total_stok');

        if ($request->filled('cari')) {
            $query->where('nama_barang', 'like', '%' . trim((string) $request->input('cari')) . '%');
        }

        if ($request->filled('kategori')) {
            $query->whereHas('kategori', function ($kategoriQuery) use ($request) {
                $kategoriQuery->where('nama_kategori', 'like', '%' . trim((string) $request->input('kategori')) . '%');
            });
        }

        if ($request->filled('mulai')) {
            $query->whereDate('created_at', '>=', $request->input('mulai'));
        }

        if ($request->filled('selesai')) {
            $query->whereDate('created_at', '<=', $request->input('selesai'));
        }

        if ($request->filled('stok_min')) {
            if ($stokJenis === 'semua') {
                $query->whereRaw($totalStokExpression . ' >= ?', [(int) $request->input('stok_min')]);
            } else {
                $query->where($stokJenis, '>=', (int) $request->input('stok_min'));
            }
        }

        if ($request->filled('stok_max')) {
            if ($stokJenis === 'semua') {
                $query->whereRaw($totalStokExpression . ' <= ?', [(int) $request->input('stok_max')]);
            } else {
                $query->where($stokJenis, '<=', (int) $request->input('stok_max'));
            }
        }

        if ($manualStokSort) {
            if ($stokJenis === 'semua') {
                $query->orderByRaw($totalStokExpression . ' ' . $sortDirection);
            } else {
                $query->orderBy($stokJenis, $sortDirection);
            }
        }

        return $query->orderByDesc('created_at')->orderByDesc('id');
    }
}
