<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\Kategori;
use App\Models\Penarikan;
use App\Services\DocxTableExportService;
use App\Services\PdfTableExportService;
use App\Support\LogEditHelper;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

class KategoriController extends Controller
{
    public function index(Request $request): View
    {
        $detailKategori = null;
        $detailViewData = [];
        $detailId = (int) $request->input('detail', 0);

        if ($detailId > 0) {
            $detailKategori = Kategori::find($detailId);

            if ($detailKategori) {
                [, $detailViewData] = $this->detailViewData($detailId);
            }
        }

        return view('pages.kategori', array_merge([
            'judul' => 'Kategori',
            'data' => $this->filteredKategori($request),
            'detailId' => $detailId,
            'detailKategori' => $detailKategori,
        ], $detailViewData));
    }

    public function exportDocx(Request $request, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        return $docx->download('Laporan Kategori', ['No', 'Tanggal', 'Nama Kategori', 'Jumlah Barang'], $this->exportRows($request), 'kategori-' . now()->format('Ymd-His'));
    }

    public function exportPdf(Request $request, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        return $pdf->download('Laporan Kategori', ['No', 'Tanggal', 'Nama Kategori', 'Jumlah Barang'], $this->exportRows($request), 'kategori-' . now()->format('Ymd-His'));
    }

    public function exportDetailBarangDocx(int $id, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        [$kategori, $data] = $this->detailViewData($id);
        $rows = $data['barangList']->map(fn ($item, $index) => [
            $index + 1,
            optional($item->created_at)->timezone(config('app.timezone'))->format('d/m/Y H:i'),
            $item->nama_barang,
            $item->stok_baik,
            $item->stok_kurang_baik,
            $item->stok_rusak,
            (int) $item->stok_baik + (int) $item->stok_kurang_baik + (int) $item->stok_rusak,
        ])->toArray();

        return $docx->download('Daftar Barang: ' . $kategori->nama_kategori, ['No', 'Tanggal', 'Nama Barang', 'Baik', 'Kurang Baik', 'Rusak', 'Total'], $rows, 'barang-kategori-' . Str::slug($kategori->nama_kategori) . '-' . now()->format('Ymd-His'));
    }

    public function exportDetailBarangPdf(int $id, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        [$kategori, $data] = $this->detailViewData($id);
        $rows = $data['barangList']->map(fn ($item, $index) => [
            $index + 1,
            optional($item->created_at)->timezone(config('app.timezone'))->format('d/m/Y H:i'),
            $item->nama_barang,
            $item->stok_baik,
            $item->stok_kurang_baik,
            $item->stok_rusak,
            (int) $item->stok_baik + (int) $item->stok_kurang_baik + (int) $item->stok_rusak,
        ])->toArray();

        return $pdf->download('Daftar Barang: ' . $kategori->nama_kategori, ['No', 'Tanggal', 'Nama Barang', 'Baik', 'Kurang Baik', 'Rusak', 'Total'], $rows, 'barang-kategori-' . Str::slug($kategori->nama_kategori) . '-' . now()->format('Ymd-His'));
    }

    private function exportRows(Request $request): array
    {
        return $this->filteredKategori($request)->map(function ($item, $index) {
            return [
                $index + 1,
                optional($item->created_at)->timezone(config('app.timezone'))->format('d/m/Y H:i'),
                $item->nama_kategori,
                $item->barang_aktif_count,
            ];
        })->toArray();
    }

    private function filteredKategori(Request $request): Collection
    {
        $query = Kategori::query()->withCount('barangAktif');

        if ($request->filled('cari')) {
            $query->where('nama_kategori', 'like', '%' . trim($request->string('cari')) . '%');
        }

        $data = $query->get();

        if ($request->filled('mulai')) {
            $data = $data->filter(function ($item) use ($request) {
                return optional($item->created_at)?->toDateString() >= $request->input('mulai');
            });
        }

        if ($request->filled('selesai')) {
            $data = $data->filter(function ($item) use ($request) {
                return optional($item->created_at)?->toDateString() <= $request->input('selesai');
            });
        }

        if ($request->filled('stok_min')) {
            $data = $data->filter(function ($item) use ($request) {
                return $item->barang_aktif_count >= (int) $request->stok_min;
            });
        }

        if ($request->filled('stok_max')) {
            $data = $data->filter(function ($item) use ($request) {
                return $item->barang_aktif_count <= (int) $request->stok_max;
            });
        }

        $sort = $request->get('sort', 'terbaru');

        if ($sort === 'jumlah_barang') {
            $sortField = 'barang_aktif_count';
            $sortDirection = $request->get('arah', 'asc') === 'desc' ? 'desc' : 'asc';
            $data = $sortDirection === 'desc'
                ? $data->sortByDesc($sortField)
                : $data->sortBy($sortField);
        } elseif ($sort === 'nama_kategori') {
            $sortField = 'nama_kategori';
            $sortDirection = $request->get('arah', 'asc') === 'desc' ? 'desc' : 'asc';
            $data = $sortDirection === 'desc'
                ? $data->sortByDesc($sortField)
                : $data->sortBy($sortField);
        } else {
            $data = $data->sortByDesc(fn ($item) => optional($item->created_at)?->timestamp ?? 0)
                ->values();
        }

        return $data->values();
    }

    public function tambah(): RedirectResponse
    {
        return redirect()->route('kategori', [
            'open_form' => 1,
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:255'],
            'tanggal' => ['required', 'date_format:Y-m-d H:i'],
            'aksi_lanjut' => ['nullable', 'string'],
        ]);

        $namaKategori = trim($validated['nama_kategori']);

        if (Kategori::withTrashed()->where('nama_kategori', $namaKategori)->exists()) {
            return back()
                ->withInput()
                ->withErrors(['nama_kategori' => 'Nama kategori sudah ada.']);
        }

        $kategori = Kategori::create([
            'nama_kategori' => $namaKategori,
            'created_at' => Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal'], config('app.timezone')),
        ]);

        LogEditHelper::catatAksi([
            'nama_tabel' => 'kategori',
            'data_id' => $kategori->id,
            'nama_data' => $kategori->nama_kategori,
            'aksi' => 'CREATE',
            'catatan' => 'Kategori baru ditambahkan.',
        ]);

        if (($validated['aksi_lanjut'] ?? '') === 'tambah_barang') {
            return redirect()
                ->route('barang.tambah', ['kategori_nama' => $kategori->nama_kategori])
                ->with('success', 'Kategori berhasil ditambahkan. Silakan lanjut tambah barang.');
        }

        return redirect()->route('kategori')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function detail(int $id): View
    {
        [$kategori, $detailViewData] = $this->detailViewData($id);

        return view('pages.kategori-detail', array_merge([
            'judul' => 'Detail Kategori',
            'kategori' => $kategori,
        ], $detailViewData));
    }

    public function edit(int $id): View
    {
        return view('pages.kategori-edit', [
            'judul' => 'Edit Kategori',
            'kategori' => Kategori::findOrFail($id),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:255'],
            'tanggal' => ['required', 'date_format:Y-m-d H:i'],
        ]);

        $kategori = Kategori::findOrFail($id);
        $namaLama = $kategori->nama_kategori;
        $tanggalLama = optional($kategori->created_at)->timezone(config('app.timezone'))->format('d/m/Y H:i');
        $namaBaru = trim($validated['nama_kategori']);
        $tanggalBaruCarbon = Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal'], config('app.timezone'));
        $tanggalBaru = $tanggalBaruCarbon->format('d/m/Y H:i');

        $kategori->update([
            'nama_kategori' => $namaBaru,
            'created_at' => $tanggalBaruCarbon,
        ]);

        LogEditHelper::catatPerubahan([
            'nama_tabel' => 'kategori',
            'data_id' => $kategori->id,
            'nama_data' => $kategori->nama_kategori,
        ], [
            [
                'kolom' => 'Nama Kategori',
                'lama' => $namaLama,
                'baru' => $namaBaru,
            ],
            [
                'kolom' => 'Tanggal',
                'lama' => $tanggalLama,
                'baru' => $tanggalBaru,
            ],
        ]);

        if ($request->input('redirect_to') === 'detail') {
            return redirect()->route('kategori.detail', $kategori->id)->with('success', 'Kategori berhasil diperbarui.');
        }

        if ($request->input('redirect_to') === 'inline') {
            return redirect()->route('kategori', ['detail' => $kategori->id])->with('success', 'Kategori berhasil diperbarui.');
        }

        return redirect()->route('kategori')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function hapus(int $id): RedirectResponse
    {
        $kategori = Kategori::findOrFail($id);

        if ($kategori->barangAktif()->exists()) {
            if (request()->input('redirect_to') === 'detail') {
                return redirect()->route('kategori.detail', $kategori->id)->with('error', 'Ada barang yang memiliki kategori ini.');
            }

            if (request()->input('redirect_to') === 'inline') {
                return redirect()->route('kategori', ['detail' => $kategori->id])->with('error', 'Ada barang yang memiliki kategori ini.');
            }

            return redirect()->route('kategori')->with('error', 'Ada barang yang memiliki kategori ini.');
        }

        $namaKategori = $kategori->nama_kategori;
        $kategori->delete();

        LogEditHelper::catatAksi([
            'nama_tabel' => 'kategori',
            'data_id' => $kategori->id,
            'nama_data' => $namaKategori,
            'aksi' => 'DELETE',
        ]);

        return redirect()->route('kategori')->with('success', 'Kategori berhasil dihapus.');
    }

    private function detailViewData(int $id): array
    {
        $kategori = Kategori::findOrFail($id);
        $barangList = Barang::query()
            ->where('kategori_id', $kategori->id)
            ->orderBy('nama_barang')
            ->get();

        $barangIds = $barangList->pluck('id')->filter()->values();

        $riwayatBarangMasuk = collect();
        $riwayatBarangKeluar = collect();

        if ($barangIds->isNotEmpty()) {
            $riwayatBarangMasuk = BarangMasuk::query()
                ->with(['detail.barang'])
                ->whereHas('detail', function ($query) use ($barangIds) {
                    $query->whereIn('barang_id', $barangIds);
                })
                ->orderByDesc('tanggal_masuk')
                ->get()
                ->map(function (BarangMasuk $transaksi) use ($barangIds) {
                    $detailKategori = $transaksi->detail
                        ->whereIn('barang_id', $barangIds)
                        ->values();

                    return [
                        'id' => $transaksi->id,
                        'tanggal' => optional($transaksi->tanggal_masuk)?->timezone(config('app.timezone'))->format('d/m/Y H:i'),
                        'sumber' => $transaksi->sumber_toko,
                        'dana_keluar' => $transaksi->dana_keluar,
                        'barang' => $detailKategori->pluck('barang.nama_barang')->filter()->unique()->implode(', '),
                        'total_qty' => $detailKategori->sum(function ($detail) {
                            return (int) $detail->qty_baik + (int) $detail->qty_kurang_baik + (int) $detail->qty_rusak;
                        }),
                    ];
                });

            $riwayatBarangKeluar = Penarikan::query()
                ->with(['detail.barang'])
                ->whereHas('detail', function ($query) use ($barangIds) {
                    $query->whereIn('barang_id', $barangIds);
                })
                ->orderByDesc('tanggal_penarikan')
                ->get()
                ->map(function (Penarikan $transaksi) use ($barangIds) {
                    $detailKategori = $transaksi->detail
                        ->whereIn('barang_id', $barangIds)
                        ->values();

                    return [
                        'id' => $transaksi->id,
                        'tanggal' => optional($transaksi->tanggal_penarikan)?->timezone(config('app.timezone'))->format('d/m/Y H:i'),
                        'status' => $transaksi->status,
                        'ulasan' => $transaksi->ulasan,
                        'barang' => $detailKategori->pluck('barang.nama_barang')->filter()->unique()->implode(', '),
                        'total_qty' => $detailKategori->sum(function ($detail) {
                            return (int) $detail->qty_baik + (int) $detail->qty_kurang_baik + (int) $detail->qty_rusak;
                        }),
                    ];
                });
        }

        return [$kategori, [
            'kategori' => $kategori,
            'barangList' => $barangList,
            'riwayatBarangMasuk' => $riwayatBarangMasuk,
            'riwayatBarangKeluar' => $riwayatBarangKeluar,
        ]];
    }

    public function pulihkan(int $id): RedirectResponse
    {
        $kategori = Kategori::onlyTrashed()->findOrFail($id);
        $kategori->restore();

        LogEditHelper::catatAksi([
            'nama_tabel' => 'kategori',
            'data_id' => $kategori->id,
            'nama_data' => $kategori->nama_kategori,
            'aksi' => 'RESTORE',
        ]);

        return redirect()->route('kategori')->with('success', 'Kategori berhasil dipulihkan.');
    }
}
