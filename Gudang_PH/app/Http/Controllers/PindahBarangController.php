<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\DetailPindahBarang;
use App\Models\PindahBarang;
use App\Models\Ruangan;
use App\Models\StokRuangan;
use App\Services\DocxTableExportService;
use App\Services\PdfTableExportService;
use App\Support\LogEditHelper;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class PindahBarangController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $detailTransaksi = null;
        $detailId = (int) $request->input('detail', 0);

        if ($detailId > 0) {
            $detailTransaksi = PindahBarang::with(['asal', 'tujuan', 'detail.barang', 'pembuat', 'reviewer'])->find($detailId);
            if ($detailTransaksi) {
                // Simplified authorization: creator or manager/admin can view
                if (!($user->isManager() || $user->isAdmin()) && $detailTransaksi->created_by !== $user->id) {
                    abort(403);
                }
            }
        }

        return view('pages.pindah-barang', array_merge($this->formData(), [
            'judul' => 'Pindah Barang',
            'data' => $this->filteredQuery($request, $user)->get(),
            'daftarRuangan' => Ruangan::query()->orderBy('nama_ruangan')->pluck('nama_ruangan')->unique()->values(),
            'daftarBarang' => Barang::query()->orderBy('nama_barang')->pluck('nama_barang')->unique()->values(),
            'detailId' => $detailId,
            'detailTransaksi' => $detailTransaksi,
        ]));
    }

    public function tambah(): RedirectResponse
    {
        return redirect()->route('pindah-barang', ['open_form' => 1]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $validated = $this->validatePindahBarang($request);
        $user = $request->user();
        $asal = Ruangan::findOrFail((int) $validated['ruangan_asal_id']);
        $tujuan = Ruangan::findOrFail((int) $validated['ruangan_tujuan_id']);
        $items = $this->normalizedItems($validated['items']);

        if ($user->isTeacher()) {
            DB::transaction(function () use ($validated, $user, $asal, $tujuan, $items) {
                $mutasi = PindahBarang::create([
                    'tanggal_mutasi' => Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal_mutasi'], config('app.timezone')),
                    'ruangan_asal_id' => $asal->id,
                    'ruangan_tujuan_id' => $tujuan->id,
                    'catatan' => trim((string) ($validated['catatan'] ?? '')) ?: null,
                    'status' => 'pending',
                    'created_by' => $user->id,
                ]);

                foreach ($items as $item) {
                    DetailPindahBarang::create([
                        'pindah_barang_id' => $mutasi->id,
                        'barang_id' => $item['barang_id'],
                        'qty_baik' => $item['qty_baik'],
                        'qty_kurang_baik' => $item['qty_kurang_baik'],
                        'qty_rusak' => $item['qty_rusak'],
                    ]);
                }

                LogEditHelper::catatAksi([
                    'nama_tabel' => 'pindah_barang',
                    'data_id' => $mutasi->id,
                    'nama_data' => $asal->nama_ruangan . ' → ' . $tujuan->nama_ruangan,
                    'aksi' => 'REQUEST',
                    'catatan' => 'Permintaan pemindahan ruangan dibuat oleh guru. Status: Pending.',
                ]);
            });

            return redirect()->route('pindah-barang')->with('success', 'Permintaan pemindahan barang berhasil dikirim dan menunggu tinjauan.');
        }

        // Manager / Admin flow (direct approved)
        try {
            DB::transaction(function () use ($validated, $user, $asal, $tujuan, $items) {
                foreach ($items as $item) {
                    $this->pastikanStokRuanganCukup($asal->id, $item);
                }

                $mutasi = PindahBarang::create([
                    'tanggal_mutasi' => Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal_mutasi'], config('app.timezone')),
                    'ruangan_asal_id' => $asal->id,
                    'ruangan_tujuan_id' => $tujuan->id,
                    'catatan' => trim((string) ($validated['catatan'] ?? '')) ?: null,
                    'status' => 'approved',
                    'created_by' => $user->id,
                    'reviewed_by' => $user->id,
                    'reviewed_at' => now(),
                ]);

                foreach ($items as $item) {
                    DetailPindahBarang::create([
                        'pindah_barang_id' => $mutasi->id,
                        'barang_id' => $item['barang_id'],
                        'qty_baik' => $item['qty_baik'],
                        'qty_kurang_baik' => $item['qty_kurang_baik'],
                        'qty_rusak' => $item['qty_rusak'],
                    ]);

                    $this->mutasiStokRuangan($asal->id, $tujuan->id, $item);
                }

                LogEditHelper::catatAksi([
                    'nama_tabel' => 'pindah_barang',
                    'data_id' => $mutasi->id,
                    'nama_data' => $asal->nama_ruangan . ' → ' . $tujuan->nama_ruangan,
                    'aksi' => 'CREATE',
                    'catatan' => 'Pindah Barang dibuat langsung oleh manager/admin.',
                ]);
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            if ($exception->getStatusCode() === 422) {
                return back()->withInput()->withErrors([
                    'items' => 'Stok ruangan asal tidak mencukupi untuk pemindahan ini.',
                ]);
            }

            throw $exception;
        }

        return redirect()->route('pindah-barang')->with('success', 'Pindah Barang berhasil disimpan.');
    }

    public function setujui(Request $request, int $id): RedirectResponse
    {
        $mutasi = PindahBarang::with(['asal', 'tujuan', 'detail'])->findOrFail($id);

        if (! $mutasi->isPending()) {
            return back()->with('error', 'Permintaan ini sudah diproses.');
        }

        try {
            DB::transaction(function () use ($mutasi, $request) {
                foreach ($mutasi->detail as $detail) {
                    $item = [
                        'barang_id' => $detail->barang_id,
                        'qty_baik' => $detail->qty_baik,
                        'qty_kurang_baik' => $detail->qty_kurang_baik,
                        'qty_rusak' => $detail->qty_rusak,
                    ];
                    $this->pastikanStokRuanganCukup($mutasi->ruangan_asal_id, $item);
                    $this->mutasiStokRuangan($mutasi->ruangan_asal_id, $mutasi->ruangan_tujuan_id, $item);
                }

                $mutasi->update([
                    'status' => 'approved',
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now(),
                    'rejection_reason' => null,
                ]);

                LogEditHelper::catatAksi([
                    'nama_tabel' => 'pindah_barang',
                    'data_id' => $mutasi->id,
                    'nama_data' => $mutasi->asal->nama_ruangan . ' → ' . $mutasi->tujuan->nama_ruangan,
                    'aksi' => 'APPROVE',
                    'catatan' => 'Permintaan pemindahan barang disetujui.',
                ]);
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            if ($exception->getStatusCode() === 422) {
                return back()->with('error', 'Stok ruangan asal tidak mencukupi saat ini untuk menyetujui pemindahan.');
            }

            throw $exception;
        }

        return back()->with('success', 'Permintaan pemindahan barang berhasil disetujui.');
    }

    public function tolak(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $mutasi = PindahBarang::with(['asal', 'tujuan'])->findOrFail($id);

        if (! $mutasi->isPending()) {
            return back()->with('error', 'Permintaan ini sudah diproses.');
        }

        $mutasi->update([
            'status' => 'rejected',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'rejection_reason' => trim($validated['rejection_reason']),
        ]);

        LogEditHelper::catatAksi([
            'nama_tabel' => 'pindah_barang',
            'data_id' => $mutasi->id,
            'nama_data' => $mutasi->asal->nama_ruangan . ' → ' . $mutasi->tujuan->nama_ruangan,
            'aksi' => 'REJECT',
            'catatan' => 'Permintaan pemindahan barang ditolak. Alasan: ' . trim($validated['rejection_reason']),
        ]);

        return back()->with('success', 'Permintaan pemindahan barang berhasil ditolak.');
    }

    public function exportDocx(Request $request, DocxTableExportService $exportService)
    {
        return $exportService->download('Daftar Pindah Barang', ['No', 'Tanggal', 'Asal', 'Tujuan', 'Jumlah Barang', 'Status', 'Pembuat', 'Catatan'], $this->exportRows($request), 'pindah-barang-' . now()->format('Ymd-His'));
    }

    public function exportPdf(Request $request, PdfTableExportService $exportService)
    {
        return $exportService->download('Daftar Pindah Barang', ['No', 'Tanggal', 'Asal', 'Tujuan', 'Jumlah Barang', 'Status', 'Pembuat', 'Catatan'], $this->exportRows($request), 'pindah-barang-' . now()->format('Ymd-His'));
    }

    public function exportDetailDocx(int $id, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        $transaksi = PindahBarang::with(['detail.barang.kategori', 'asal', 'tujuan', 'pembuat'])->findOrFail($id);
        $rows = $transaksi->detail->map(fn ($detail, $index) => [
            $index + 1,
            $detail->barang?->kategori?->nama_kategori ?? '-',
            $detail->barang?->nama_barang ?? '-',
            $detail->qty_baik,
            $detail->qty_kurang_baik,
            $detail->qty_rusak,
            (int) $detail->qty_baik + (int) $detail->qty_kurang_baik + (int) $detail->qty_rusak,
        ])->toArray();

        $meta = [
            'Tanggal' => optional($transaksi->tanggal_mutasi)->timezone(config('app.timezone'))->format('d/m/Y H:i'),
            'Asal' => $transaksi->asal?->nama_ruangan ?? '-',
            'Tujuan' => $transaksi->tujuan?->nama_ruangan ?? '-',
            'Pembuat' => $transaksi->pembuat?->username ?? '-',
            'Status' => ucfirst($transaksi->status),
        ];

        return $docx->download('Detail Pindah Barang', ['No', 'Kategori', 'Barang', 'Baik', 'Kurang Baik', 'Rusak', 'Total'], $rows, 'pindah-barang-detail-' . $id . '-' . now()->format('Ymd-His'), $meta);
    }

    public function exportDetailPdf(int $id, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        $transaksi = PindahBarang::with(['detail.barang.kategori', 'asal', 'tujuan', 'pembuat'])->findOrFail($id);
        $rows = $transaksi->detail->map(fn ($detail, $index) => [
            $index + 1,
            $detail->barang?->kategori?->nama_kategori ?? '-',
            $detail->barang?->nama_barang ?? '-',
            $detail->qty_baik,
            $detail->qty_kurang_baik,
            $detail->qty_rusak,
            (int) $detail->qty_baik + (int) $detail->qty_kurang_baik + (int) $detail->qty_rusak,
        ])->toArray();

        $meta = [
            'Tanggal' => optional($transaksi->tanggal_mutasi)->timezone(config('app.timezone'))->format('d/m/Y H:i'),
            'Asal' => $transaksi->asal?->nama_ruangan ?? '-',
            'Tujuan' => $transaksi->tujuan?->nama_ruangan ?? '-',
            'Pembuat' => $transaksi->pembuat?->username ?? '-',
            'Status' => ucfirst($transaksi->status),
        ];

        return $pdf->download('Detail Pindah Barang', ['No', 'Kategori', 'Barang', 'Baik', 'Kurang Baik', 'Rusak', 'Total'], $rows, 'pindah-barang-detail-' . $id . '-' . now()->format('Ymd-His'), $meta);
    }

    private function exportRows(Request $request): array
    {
        $user = $request->user();

        return $this->filteredQuery($request, $user)->get()->map(function (PindahBarang $item, int $index) {
            return [
                $index + 1,
                optional($item->tanggal_mutasi)->format('d/m/Y H:i'),
                $item->asal?->nama_ruangan ?? '-',
                $item->tujuan?->nama_ruangan ?? '-',
                $item->detail_count . ' item',
                $item->status,
                $item->pembuat?->username ?? '-',
                $item->catatan ?? '-',
            ];
        })->all();
    }

    private function formData(): array
    {
        return [
            'ruanganList' => Ruangan::query()->orderBy('nama_ruangan')->get(),
            'barangList' => Barang::query()->orderBy('nama_barang')->get(),
            'items' => old('items', [[
                'barang_id' => '',
                'barang_nama' => '',
                'qty_baik' => 0,
                'qty_kurang_baik' => 0,
                'qty_rusak' => 0,
            ]]),
        ];
    }

    private function validatePindahBarang(Request $request): array
    {
        $validator = Validator::make($request->all(), [
            'tanggal_mutasi' => ['required', 'date_format:Y-m-d H:i'],
            'ruangan_asal_id' => ['required', 'integer', 'exists:ruangan,id'],
            'ruangan_tujuan_id' => ['required', 'integer', 'exists:ruangan,id'],
            'catatan' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.barang_id' => ['nullable', 'integer'],
            'items.*.barang_nama' => ['nullable', 'string'],
            'items.*.qty_baik' => ['nullable', 'integer', 'min:0'],
            'items.*.qty_kurang_baik' => ['nullable', 'integer', 'min:0'],
            'items.*.qty_rusak' => ['nullable', 'integer', 'min:0'],
        ], [
            'tanggal_mutasi.required' => 'Tanggal pemindahan wajib diisi.',
            'ruangan_asal_id.required' => 'Ruangan asal wajib dipilih.',
            'ruangan_tujuan_id.required' => 'Ruangan tujuan wajib dipilih.',
        ]);

        $validator->after(function ($validator) use ($request) {
            if ((int) $request->input('ruangan_asal_id') === (int) $request->input('ruangan_tujuan_id')) {
                $validator->errors()->add('ruangan_tujuan_id', 'Ruangan tujuan harus berbeda dari ruangan asal.');
            }

            foreach ((array) $request->input('items', []) as $index => $item) {
                $barangId = $this->resolveBarangId($item);
                if ($barangId <= 0) {
                    $validator->errors()->add("items.$index.barang_nama", 'Barang harus dipilih dari daftar yang tersedia.');
                }
                if (((int) ($item['qty_baik'] ?? 0) + (int) ($item['qty_kurang_baik'] ?? 0) + (int) ($item['qty_rusak'] ?? 0)) <= 0) {
                    $validator->errors()->add("items.$index.qty_baik", 'Minimal satu jumlah barang harus diisi.');
                }
            }
        });

        return $validator->validate();
    }

    private function filteredQuery(Request $request, $user)
    {
        $query = PindahBarang::query()
            ->with(['asal', 'tujuan', 'detail.barang', 'pembuat', 'reviewer'])
            ->withCount('detail');

        if ($user->isTeacher()) {
            $query->where('created_by', $user->id);
        }

        return $query
            ->when($request->filled('asal'), function ($query) use ($request) {
                $asal = trim((string) $request->input('asal'));
                $query->whereHas('asal', fn ($ruanganQuery) => $ruanganQuery->where('nama_ruangan', 'like', '%' . $asal . '%'));
            })
            ->when($request->filled('tujuan'), function ($query) use ($request) {
                $tujuan = trim((string) $request->input('tujuan'));
                $query->whereHas('tujuan', fn ($ruanganQuery) => $ruanganQuery->where('nama_ruangan', 'like', '%' . $tujuan . '%'));
            })
            ->when($request->filled('barang'), function ($query) use ($request) {
                $barang = trim((string) $request->input('barang'));
                $query->whereHas('detail.barang', fn ($barangQuery) => $barangQuery->where('nama_barang', 'like', '%' . $barang . '%'));
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->input('status'));
            })
            ->when($request->filled('mulai'), fn ($query) => $query->whereDate('tanggal_mutasi', '>=', $request->input('mulai')))
            ->when($request->filled('selesai'), fn ($query) => $query->whereDate('tanggal_mutasi', '<=', $request->input('selesai')))
            ->orderByDesc('tanggal_mutasi')
            ->orderByDesc('id');
    }

    private function normalizedItems(array $items): array
    {
        return collect($items)->map(fn (array $item) => [
            'barang_id' => $this->resolveBarangId($item),
            'qty_baik' => (int) ($item['qty_baik'] ?? 0),
            'qty_kurang_baik' => (int) ($item['qty_kurang_baik'] ?? 0),
            'qty_rusak' => (int) ($item['qty_rusak'] ?? 0),
        ])->all();
    }

    private function resolveBarangId(array $item): int
    {
        $barangId = (int) ($item['barang_id'] ?? 0);
        if ($barangId > 0) {
            return $barangId;
        }

        return (int) Barang::query()->where('nama_barang', trim((string) ($item['barang_nama'] ?? '')))->value('id');
    }

    private function pastikanStokRuanganCukup(int $ruanganId, array $item): void
    {
        $stok = StokRuangan::query()->where('ruangan_id', $ruanganId)->where('barang_id', $item['barang_id'])->lockForUpdate()->first();
        if (! $stok || $stok->stok_baik < $item['qty_baik'] || $stok->stok_kurang_baik < $item['qty_kurang_baik'] || $stok->stok_rusak < $item['qty_rusak']) {
            abort(422, 'Stok ruangan asal tidak mencukupi untuk pemindahan ini.');
        }
    }

    private function mutasiStokRuangan(int $asalId, int $tujuanId, array $item): void
    {
        $stokAsal = StokRuangan::query()->where('ruangan_id', $asalId)->where('barang_id', $item['barang_id'])->lockForUpdate()->firstOrFail();
        $stokAsal->decrement('stok_baik', $item['qty_baik']);
        $stokAsal->decrement('stok_kurang_baik', $item['qty_kurang_baik']);
        $stokAsal->decrement('stok_rusak', $item['qty_rusak']);

        $stokTujuan = StokRuangan::query()->firstOrCreate([
            'ruangan_id' => $tujuanId,
            'barang_id' => $item['barang_id'],
        ], [
            'stok_baik' => 0,
            'stok_kurang_baik' => 0,
            'stok_rusak' => 0,
        ]);

        $stokTujuan->increment('stok_baik', $item['qty_baik']);
        $stokTujuan->increment('stok_kurang_baik', $item['qty_kurang_baik']);
        $stokTujuan->increment('stok_rusak', $item['qty_rusak']);
    }
}
