<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\DetailBarangMasuk;
use App\Services\DocxTableExportService;
use App\Services\PdfTableExportService;
use App\Support\LogEditHelper;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BarangMasukController extends Controller
{
    public function index(Request $request): View
    {
        $query = $this->filteredQuery($request);
        $querySumber = clone $query;
        $detailTransaksi = null;
        $detailFormData = [];
        $detailId = (int) $request->input('detail', 0);

        if ($detailId > 0) {
            $detailTransaksi = BarangMasuk::with(['detail.barang', 'reviewer'])->findOrFail($detailId);
            $detailFormData = $this->barangMasukEditFormData($detailTransaksi);
        }

        return view('pages.barang-masuk', array_merge([
            'judul' => 'Barang Masuk',
            'riwayat' => $query->get(),
            'daftarSumber' => $querySumber
                ->whereNotNull('sumber_toko')
                ->orderBy('sumber_toko')
                ->pluck('sumber_toko')
                ->filter()
                ->unique()
                ->values(),
            'daftarKategori' => Barang::query()
                ->with('kategori')
                ->get()
                ->pluck('kategori.nama_kategori')
                ->filter()
                ->unique()
                ->sort()
                ->values(),
            'detailId' => $detailId,
            'detailTransaksi' => $detailTransaksi,
        ], $this->barangMasukFormData($request), $detailFormData));
    }

    public function exportDocx(Request $request, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        return $docx->download('Laporan Barang Masuk', ['No', 'Tanggal', 'Sumber', 'Dana Keluar', 'Catatan'], $this->exportRows($request), 'barang-masuk-' . now()->format('Ymd-His'));
    }

    public function exportPdf(Request $request, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        return $pdf->download('Laporan Barang Masuk', ['No', 'Tanggal', 'Sumber', 'Dana Keluar', 'Catatan'], $this->exportRows($request), 'barang-masuk-' . now()->format('Ymd-His'));
    }

    public function exportDetailDocx(int $id, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        $transaksi = BarangMasuk::with(['detail.barang.kategori'])->findOrFail($id);
        $rows = $transaksi->detail->map(fn ($detail, $index) => [
            $index + 1,
            $detail->barang?->kategori?->nama_kategori ?? '-',
            $detail->barang?->nama_barang ?? '-',
            $detail->qty_baik,
            $detail->qty_kurang_baik,
            $detail->qty_rusak,
            $detail->qty_baik + $detail->qty_kurang_baik + $detail->qty_rusak,
        ])->toArray();

        $meta = [
            'Tanggal' => optional($transaksi->tanggal_masuk)->timezone(config('app.timezone'))->format('d/m/Y H:i'),
            'Sumber' => $transaksi->sumber_toko,
            'Dana Keluar' => $transaksi->dana_keluar ? 'Rp ' . number_format($transaksi->dana_keluar, 0, ',', '.') : '-',
            'Status' => ucfirst($transaksi->status),
        ];

        return $docx->download('Detail Barang Masuk', ['No', 'Kategori', 'Barang', 'Baik', 'Kurang Baik', 'Rusak', 'Total'], $rows, 'barang-masuk-detail-' . $id . '-' . now()->format('Ymd-His'), $meta);
    }

    public function exportDetailPdf(int $id, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        $transaksi = BarangMasuk::with(['detail.barang.kategori'])->findOrFail($id);
        $rows = $transaksi->detail->map(fn ($detail, $index) => [
            $index + 1,
            $detail->barang?->kategori?->nama_kategori ?? '-',
            $detail->barang?->nama_barang ?? '-',
            $detail->qty_baik,
            $detail->qty_kurang_baik,
            $detail->qty_rusak,
            $detail->qty_baik + $detail->qty_kurang_baik + $detail->qty_rusak,
        ])->toArray();

        $meta = [
            'Tanggal' => optional($transaksi->tanggal_masuk)->timezone(config('app.timezone'))->format('d/m/Y H:i'),
            'Sumber' => $transaksi->sumber_toko,
            'Dana Keluar' => $transaksi->dana_keluar ? 'Rp ' . number_format($transaksi->dana_keluar, 0, ',', '.') : '-',
            'Status' => ucfirst($transaksi->status),
        ];

        return $pdf->download('Detail Barang Masuk', ['No', 'Kategori', 'Barang', 'Baik', 'Kurang Baik', 'Rusak', 'Total'], $rows, 'barang-masuk-detail-' . $id . '-' . now()->format('Ymd-His'), $meta);
    }

    public function tambah(Request $request): RedirectResponse
    {
        return redirect()->route('barang-masuk', array_filter([
            'open_form' => 1,
            'barang_nama' => trim((string) $request->input('barang_nama', '')),
        ], fn ($value) => filled($value)));
    }

    public function simpan(Request $request): RedirectResponse
    {
        $validated = $this->validateBarangMasuk($request);

        DB::transaction(function () use ($validated, $request) {
            $barangMasuk = BarangMasuk::create([
                'tanggal_masuk' => Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal_masuk'], config('app.timezone')),
                'sumber_toko' => trim($validated['sumber_toko']),
                'dana_keluar' => $validated['dana_keluar'] ?? null,
                'catatan' => isset($validated['catatan']) ? trim((string) $validated['catatan']) : null,
                'status' => 'pending',
                'gambar_paths' => $this->storeGambar($request),
            ]);

            $items = $this->normalizedItems($validated['items']);
            $this->simpanDetail($barangMasuk, $items);

            LogEditHelper::catatAksi([
                'nama_tabel' => 'barang_masuk',
                'data_id' => $barangMasuk->id,
                'nama_data' => $barangMasuk->sumber_toko,
                'aksi' => 'CREATE',
                'catatan' => 'Transaksi barang masuk baru ditambahkan dengan status pending.',
            ]);
        });

        return redirect()->route('barang-masuk')->with('success', 'Barang masuk berhasil ditambahkan.');
    }

    public function edit(int $id): View
    {
        $barangMasuk = BarangMasuk::with(['detail.barang', 'reviewer'])->findOrFail($id);

        return view('pages.barang-masuk-edit', array_merge([
            'judul' => 'Edit Barang Masuk',
        ], $this->barangMasukEditFormData($barangMasuk)));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $validated = $this->validateBarangMasuk($request);
        $barangMasuk = BarangMasuk::with('detail')->findOrFail($id);

        DB::transaction(function () use ($validated, $barangMasuk, $request) {
            $tanggalLama = optional($barangMasuk->tanggal_masuk)->timezone(config('app.timezone'))->format('d/m/Y H:i');
            $sumberLama = $barangMasuk->sumber_toko;
            $danaLama = LogEditHelper::normalizeValue($barangMasuk->dana_keluar);
            $statusLama = $barangMasuk->status;
            $detailLama = $this->detailSummary($barangMasuk->detail);
            $gambarLama = $this->existingGambarPaths($barangMasuk);

            if ($barangMasuk->isApproved()) {
                $this->rollbackStock($barangMasuk->detail);
            }
            $barangMasuk->detail()->delete();

            $tanggalBaruCarbon = Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal_masuk'], config('app.timezone'));
            $tanggalBaru = $tanggalBaruCarbon->format('d/m/Y H:i');
            $sumberBaru = trim($validated['sumber_toko']);
            $danaBaru = LogEditHelper::normalizeValue($validated['dana_keluar'] ?? null);

            $gambarBaru = $this->storeGambar($request, $this->existingGambarPaths($barangMasuk));

            $barangMasuk->update([
                'tanggal_masuk' => $tanggalBaruCarbon,
                'sumber_toko' => $sumberBaru,
                'dana_keluar' => $validated['dana_keluar'] ?? null,
                'catatan' => isset($validated['catatan']) ? trim((string) $validated['catatan']) : null,
                'status' => $statusLama === 'rejected' ? 'pending' : $statusLama,
                'reviewed_by' => $statusLama === 'rejected' ? null : $barangMasuk->reviewed_by,
                'reviewed_at' => $statusLama === 'rejected' ? null : $barangMasuk->reviewed_at,
                'rejection_reason' => $statusLama === 'rejected' ? null : $barangMasuk->rejection_reason,
                'gambar_paths' => $gambarBaru,
            ]);

            $items = $this->normalizedItems($validated['items']);
            if ($barangMasuk->isApproved()) {
                $this->simpanDetailDanTerapkanStok($barangMasuk, $items);
            } else {
                $this->simpanDetail($barangMasuk, $items);
            }
            $detailBaru = $this->itemsSummary($items);

            LogEditHelper::catatPerubahan([
                'nama_tabel' => 'barang_masuk',
                'data_id' => $barangMasuk->id,
                'nama_data' => $sumberBaru,
            ], [
                ['kolom' => 'Tanggal Masuk', 'lama' => $tanggalLama, 'baru' => $tanggalBaru],
                ['kolom' => 'Sumber', 'lama' => $sumberLama, 'baru' => $sumberBaru],
                ['kolom' => 'Dana Keluar', 'lama' => $danaLama, 'baru' => $danaBaru],
                ['kolom' => 'Status', 'lama' => ucfirst($statusLama), 'baru' => ucfirst($barangMasuk->status)],
                ['kolom' => 'Detail Barang', 'lama' => $detailLama, 'baru' => $detailBaru],
                ['kolom' => 'Gambar', 'lama' => count($gambarLama) > 0 ? count($gambarLama) . ' gambar' : 'Belum ada gambar', 'baru' => count($gambarBaru) > 0 ? count($gambarBaru) . ' gambar' : 'Belum ada gambar'],
            ]);
        });

        return redirect()->route('barang-masuk', ['detail' => $barangMasuk->id])->with('success', 'Barang masuk berhasil diperbarui.');
    }

    public function hapus(Request $request, int $id): RedirectResponse
    {
        $barangMasuk = BarangMasuk::with('detail')->findOrFail($id);
        $restoreStock = $request->boolean('restore_stock', true);

        try {
            DB::transaction(function () use ($barangMasuk, $restoreStock) {
                $namaData = $barangMasuk->sumber_toko;

                if ($barangMasuk->isApproved() && $restoreStock) {
                    $this->rollbackStock($barangMasuk->detail);
                }

                $barangMasuk->detail()->delete();
                $barangMasuk->delete();

                LogEditHelper::catatAksi([
                    'nama_tabel' => 'barang_masuk',
                    'data_id' => $barangMasuk->id,
                    'nama_data' => $namaData,
                    'aksi' => 'DELETE',
                    'catatan' => $restoreStock ? 'Kembalikan stok: Ya' : 'Kembalikan stok: Tidak',
                ]);
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            if ($exception->getStatusCode() === 422) {
                return redirect()->route('barang-masuk', ['detail' => $barangMasuk->id])->withErrors([
                    'barang_masuk' => 'Stok tidak cukup untuk mengembalikan transaksi ini. Pilih "Tidak kembalikan stok" jika hanya ingin menghapus riwayat.',
                ]);
            }

            throw $exception;
        }

        return redirect()->route('barang-masuk')->with('success', 'Barang masuk berhasil dihapus.');
    }

    public function setujui(Request $request, int $id): RedirectResponse
    {
        $barangMasuk = BarangMasuk::with('detail')->findOrFail($id);

        if (! $barangMasuk->isPending()) {
            return back()->with('error', 'Transaksi ini sudah diproses.');
        }

        DB::transaction(function () use ($barangMasuk, $request) {
            $this->terapkanStok($barangMasuk->detail);
            $barangMasuk->update([
                'status' => 'approved',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);

            LogEditHelper::catatAksi([
                'nama_tabel' => 'barang_masuk',
                'data_id' => $barangMasuk->id,
                'nama_data' => $barangMasuk->sumber_toko,
                'aksi' => 'APPROVE',
                'catatan' => 'Barang masuk disetujui manager.',
            ]);
        });

        return redirect()->route('barang-masuk', ['detail' => $barangMasuk->id])->with('success', 'Barang masuk berhasil disetujui.');
    }

    public function tolak(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $barangMasuk = BarangMasuk::findOrFail($id);

        if (! $barangMasuk->isPending()) {
            return back()->with('error', 'Transaksi ini sudah diproses.');
        }

        $barangMasuk->update([
            'status' => 'rejected',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'rejection_reason' => trim($validated['rejection_reason']),
        ]);

        LogEditHelper::catatAksi([
            'nama_tabel' => 'barang_masuk',
            'data_id' => $barangMasuk->id,
            'nama_data' => $barangMasuk->sumber_toko,
            'aksi' => 'REJECT',
            'catatan' => 'Barang masuk ditolak. Alasan: ' . trim($validated['rejection_reason']),
        ]);

        return redirect()->route('barang-masuk', ['detail' => $barangMasuk->id])->with('success', 'Barang masuk berhasil ditolak.');
    }

    private function barangMasukFormData(Request $request): array
    {
        $barangDipilih = null;
        $barangNama = trim((string) $request->input('barang_nama', ''));

        if ($barangNama !== '') {
            $barangDipilih = Barang::query()
                ->whereNull('deleted_at')
                ->where('nama_barang', $barangNama)
                ->first();
        }

        return [
            'barangList' => Barang::query()->orderBy('nama_barang')->get(),
            'items' => old('items', [
                [
                    'barang_id' => $barangDipilih?->id ?? '',
                    'barang_nama' => $barangDipilih?->nama_barang ?? $barangNama,
                    'qty_baik' => 0,
                    'qty_kurang_baik' => 0,
                    'qty_rusak' => 0,
                ],
            ]),
        ];
    }

    private function barangMasukEditFormData(BarangMasuk $barangMasuk): array
    {
        return [
            'transaksi' => $barangMasuk,
            'barangList' => Barang::query()->orderBy('nama_barang')->get(),
            'items' => old('items', $barangMasuk->detail->map(function (DetailBarangMasuk $item) {
                return [
                    'barang_id' => $item->barang_id,
                    'barang_nama' => $item->barang?->nama_barang,
                    'qty_baik' => $item->qty_baik,
                    'qty_kurang_baik' => $item->qty_kurang_baik,
                    'qty_rusak' => $item->qty_rusak,
                ];
            })->all()),
        ];
    }

    private function validateBarangMasuk(Request $request): array
    {
        $validator = Validator::make($request->all(), [
            'tanggal_masuk' => ['required', 'date_format:Y-m-d H:i'],
            'sumber_toko' => ['required', 'string', 'max:255'],
            'dana_keluar' => ['nullable', 'integer', 'min:0'],
            'catatan' => ['nullable', 'string'],
            'gambar' => ['nullable', 'array'],
            'gambar.*' => ['image', 'max:4096'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.barang_id' => ['nullable', 'integer'],
            'items.*.barang_nama' => ['nullable', 'string', 'max:255'],
            'items.*.qty_baik' => ['nullable', 'integer', 'min:0'],
            'items.*.qty_kurang_baik' => ['nullable', 'integer', 'min:0'],
            'items.*.qty_rusak' => ['nullable', 'integer', 'min:0'],
        ], [
            'tanggal_masuk.required' => 'Tanggal masuk wajib diisi.',
            'sumber_toko.required' => 'Sumber wajib diisi.',
            'gambar.array' => 'Format upload gambar tidak valid.',
            'gambar.*.image' => 'Setiap file harus berupa gambar.',
            'gambar.*.max' => 'Ukuran tiap gambar maksimal 4 MB.',
            'items.required' => 'Minimal satu barang harus diisi.',
            'items.min' => 'Minimal satu barang harus diisi.',
            'items.*.barang_id.required' => 'Barang harus dipilih dari daftar yang tersedia.',
        ]);

        $validator->after(function ($validator) use ($request) {
            $items = collect($request->input('items', []));

            if ($items->isEmpty()) {
                $validator->errors()->add('items', 'Minimal satu barang harus diisi.');
                return;
            }

            $barangIds = [];

            foreach ($items as $index => $item) {
                $barangId = $this->resolveBarangId($item);
                $qtyBaik = (int) ($item['qty_baik'] ?? 0);
                $qtyKurangBaik = (int) ($item['qty_kurang_baik'] ?? 0);
                $qtyRusak = (int) ($item['qty_rusak'] ?? 0);

                if ($barangId <= 0) {
                    $validator->errors()->add("items.$index.barang_nama", 'Barang harus dipilih dari daftar yang tersedia.');
                }

                if (($qtyBaik + $qtyKurangBaik + $qtyRusak) <= 0) {
                    $validator->errors()->add("items.$index.qty_baik", 'Setiap barang harus memiliki jumlah masuk.');
                }

                if ($barangId > 0) {
                    if (in_array($barangId, $barangIds, true)) {
                        $validator->errors()->add("items.$index.barang_nama", 'Barang dalam satu transaksi tidak boleh duplikat.');
                    }

                    $barangIds[] = $barangId;
                }
            }
        });

        return $validator->validate();
    }

    private function exportRows(Request $request): array
    {
        return $this->filteredQuery($request)->get()->map(function (BarangMasuk $item, int $index) {
            return [
                $index + 1,
                optional($item->tanggal_masuk)->format('d/m/Y H:i'),
                $item->sumber_toko,
                number_format((int) ($item->dana_keluar ?? 0), 0, ',', '.'),
                $item->catatan ?? '-',
            ];
        })->all();
    }

    private function existingGambarPaths(BarangMasuk $barangMasuk): array
    {
        return collect($barangMasuk->gambar_paths ?? [])
            ->filter(fn ($path) => filled($path))
            ->values()
            ->all();
    }

    private function storeGambar(Request $request, array $oldPaths = []): array
    {
        if (! $request->hasFile('gambar')) {
            return $oldPaths;
        }

        $directory = public_path('uploads/barang-masuk');

        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $newPaths = collect($oldPaths);

        foreach ((array) $request->file('gambar', []) as $file) {
            if (! $file) {
                continue;
            }

            $filename = 'barang-masuk-' . Str::random(16) . '.' . $file->getClientOriginalExtension();
            $file->move($directory, $filename);
            $newPaths->push('uploads/barang-masuk/' . $filename);
        }

        return $newPaths->filter(fn ($path) => filled($path))->values()->all();
    }

    private function filteredQuery(Request $request)
    {
        $query = BarangMasuk::query();

        if ($request->filled('sumber_toko')) {
            $sumberToko = trim((string) $request->input('sumber_toko'));
            $query->where('sumber_toko', 'like', '%' . $sumberToko . '%');
        }

        if ($request->filled('kategori')) {
            $kategori = trim((string) $request->input('kategori'));
            $query->whereHas('detail.barang.kategori', function ($kategoriQuery) use ($kategori) {
                $kategoriQuery->where('nama_kategori', 'like', '%' . $kategori . '%');
            });
        }

        if ($request->filled('mulai')) {
            $query->whereDate('tanggal_masuk', '>=', $request->input('mulai'));
        }

        if ($request->filled('selesai')) {
            $query->whereDate('tanggal_masuk', '<=', $request->input('selesai'));
        }

        if ($request->filled('dana_min')) {
            $query->where('dana_keluar', '>=', (int) $request->input('dana_min'));
        }

        if ($request->filled('dana_max')) {
            $query->where('dana_keluar', '<=', (int) $request->input('dana_max'));
        }

        if ($request->filled('status')) {
            $query->where('status', trim((string) $request->input('status')));
        }

        return $query->orderByDesc('tanggal_masuk')->orderByDesc('id');
    }

    private function normalizedItems(array $items): array
    {
        return collect($items)
            ->map(function (array $item) {
                return [
                    'barang_id' => $this->resolveBarangId($item),
                    'qty_baik' => (int) ($item['qty_baik'] ?? 0),
                    'qty_kurang_baik' => (int) ($item['qty_kurang_baik'] ?? 0),
                    'qty_rusak' => (int) ($item['qty_rusak'] ?? 0),
                ];
            })
            ->all();
    }

    private function resolveBarangId(array $item): int
    {
        $barangId = (int) ($item['barang_id'] ?? 0);

        if ($barangId > 0) {
            return $barangId;
        }

        $namaBarang = trim((string) ($item['barang_nama'] ?? ''));

        if ($namaBarang === '') {
            return 0;
        }

        return (int) Barang::query()
            ->whereNull('deleted_at')
            ->where('nama_barang', $namaBarang)
            ->value('id');
    }

    private function simpanDetail(BarangMasuk $barangMasuk, array $items): void
    {
        foreach ($items as $item) {
            $barangMasuk->detail()->create($item);
        }
    }

    private function simpanDetailDanTerapkanStok(BarangMasuk $barangMasuk, array $items): void
    {
        foreach ($items as $item) {
            $barang = Barang::query()->lockForUpdate()->findOrFail($item['barang_id']);

            $barangMasuk->detail()->create($item);

            $barang->increment('stok_baik', $item['qty_baik']);
            $barang->increment('stok_kurang_baik', $item['qty_kurang_baik']);
            $barang->increment('stok_rusak', $item['qty_rusak']);
        }
    }

    private function terapkanStok($detailItems): void
    {
        foreach ($detailItems as $detail) {
            $barang = Barang::query()->lockForUpdate()->findOrFail($detail->barang_id);
            $barang->increment('stok_baik', $detail->qty_baik);
            $barang->increment('stok_kurang_baik', $detail->qty_kurang_baik);
            $barang->increment('stok_rusak', $detail->qty_rusak);
        }
    }

    private function rollbackStock($detailItems): void
    {
        foreach ($detailItems as $detail) {
            $barang = Barang::query()->lockForUpdate()->findOrFail($detail->barang_id);

            if ($barang->stok_baik < $detail->qty_baik || $barang->stok_kurang_baik < $detail->qty_kurang_baik || $barang->stok_rusak < $detail->qty_rusak) {
                abort(422, 'Stok barang tidak cukup untuk rollback transaksi barang masuk.');
            }

            $barang->decrement('stok_baik', $detail->qty_baik);
            $barang->decrement('stok_kurang_baik', $detail->qty_kurang_baik);
            $barang->decrement('stok_rusak', $detail->qty_rusak);
        }
    }

    private function detailSummary($detailItems): string
    {
        return collect($detailItems)->map(function ($detail) {
            return $detail->barang?->nama_barang . ' (B:' . $detail->qty_baik . ', KB:' . $detail->qty_kurang_baik . ', R:' . $detail->qty_rusak . ')';
        })->implode('; ');
    }

    private function itemsSummary(array $items): string
    {
        return collect($items)->map(function (array $item) {
            $barang = Barang::find($item['barang_id']);
            return ($barang?->nama_barang ?? 'Barang') . ' (B:' . $item['qty_baik'] . ', KB:' . $item['qty_kurang_baik'] . ', R:' . $item['qty_rusak'] . ')';
        })->implode('; ');
    }
}
