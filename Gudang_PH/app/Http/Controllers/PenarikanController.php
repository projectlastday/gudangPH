<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\DetailPenarikan;
use App\Models\Penarikan;
use App\Models\Ruangan;
use App\Models\StokRuangan;
use App\Models\User;
use App\Services\DocxTableExportService;
use App\Services\PdfTableExportService;
use App\Support\LogEditHelper;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class PenarikanController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $statusDipilih = $this->statusDipilih($request);
        $detailTransaksi = null;
        $detailViewData = [];
        $detailId = (int) $request->input('detail', 0);

        if ($detailId > 0) {
            $detailTransaksi = Penarikan::with(['detail.barang', 'requester', 'reviewer'])->find($detailId);

            if ($detailTransaksi) {
                $this->authorizeView($user, $detailTransaksi);
                $detailViewData = $this->detailViewData($user, $detailTransaksi);
            }
        }

        return view('pages.penarikan', array_merge($this->createFormViewData($request), [
            'judul' => 'Barang Keluar',
            'riwayat' => $this->filteredRiwayatQuery($request, $user, $statusDipilih)->get(),
            'daftarBarang' => Barang::query()->orderBy('nama_barang')->pluck('nama_barang')->unique()->values(),
            'daftarKategori' => Barang::query()
                ->with('kategori')
                ->get()
                ->pluck('kategori.nama_kategori')
                ->filter()
                ->unique()
                ->sort()
                ->values(),
            'guruList' => ($user->isManager() || $user->isAdmin())
                ? User::query()->where('role', 'teacher')->orderBy('username')->get(['username'])
                : collect(),
            'reviewerList' => ($user->isManager() || $user->isAdmin())
                ? User::query()->whereIn('role', ['manager', 'admin'])->orderBy('username')->get(['username'])
                : collect(),
            'ruanganList' => Ruangan::query()->orderBy('nama_ruangan')->get(),
            'daftarRuangan' => Ruangan::query()->orderBy('nama_ruangan')->pluck('nama_ruangan')->unique()->values(),
            'statusDipilih' => $statusDipilih,
            'detailId' => $detailId,
            'detailTransaksi' => $detailTransaksi,
        ], $detailViewData));
    }

    public function exportDocx(Request $request, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        [$headers, $rows] = $this->exportRiwayatData($request);

        return $docx->download('Laporan Barang Keluar', $headers, $rows, 'barang-keluar-' . now()->format('Ymd-His'));
    }

    public function exportPdf(Request $request, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        [$headers, $rows] = $this->exportRiwayatData($request);

        return $pdf->download('Laporan Barang Keluar', $headers, $rows, 'barang-keluar-' . now()->format('Ymd-His'));
    }

    public function exportDetailDocx(int $id, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        $transaksi = Penarikan::with(['detail.barang.kategori', 'requester', 'ruangan'])->findOrFail($id);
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
            'Tanggal' => optional($transaksi->tanggal_penarikan)->timezone(config('app.timezone'))->format('d/m/Y H:i'),
            'Pengaju' => $transaksi->requester?->username ?? '-',
            'Ruangan' => $transaksi->ruangan?->nama_ruangan ?? '-',
            'Ulasan' => $transaksi->ulasan,
            'Status' => ucfirst($transaksi->status),
        ];

        return $docx->download('Detail Barang Keluar', ['No', 'Kategori', 'Barang', 'Baik', 'Kurang Baik', 'Rusak', 'Total'], $rows, 'barang-keluar-detail-' . $id . '-' . now()->format('Ymd-His'), $meta);
    }

    public function exportDetailPdf(int $id, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        $transaksi = Penarikan::with(['detail.barang.kategori', 'requester', 'ruangan'])->findOrFail($id);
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
            'Tanggal' => optional($transaksi->tanggal_penarikan)->timezone(config('app.timezone'))->format('d/m/Y H:i'),
            'Pengaju' => $transaksi->requester?->username ?? '-',
            'Ruangan' => $transaksi->ruangan?->nama_ruangan ?? '-',
            'Ulasan' => $transaksi->ulasan,
            'Status' => ucfirst($transaksi->status),
        ];

        return $pdf->download('Detail Barang Keluar', ['No', 'Kategori', 'Barang', 'Baik', 'Kurang Baik', 'Rusak', 'Total'], $rows, 'barang-keluar-detail-' . $id . '-' . now()->format('Ymd-His'), $meta);
    }

    public function tambah(Request $request): RedirectResponse
    {
        return redirect()->route('barang-keluar', [
            'open_form' => 1,
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $request->merge([
            'ruangan_id' => $this->resolveRuanganId($request),
        ]);

        $validated = $this->validatePenarikan($request);
        $user = $request->user();

        if ($user->isTeacher()) {
            $ruanganId = $validated['ruangan_id'] ?? $user->ruangan_id;

            if (! $ruanganId) {
                return back()->withErrors(['ruangan_id' => 'Akun guru belum punya ruangan. Pilih ruangan dulu di halaman akun.'])->withInput();
            }

            DB::transaction(function () use ($validated, $user, $ruanganId) {
                $penarikan = Penarikan::create([
                    'tanggal_penarikan' => Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal_penarikan'], config('app.timezone')),
                    'ulasan' => trim($validated['ulasan']),
                    'status' => 'pending',
                    'requested_by' => $user->id,
                    'ruangan_id' => $ruanganId,
                ]);

                $items = $this->normalizedItems($validated['items']);
                $this->simpanDetail($penarikan, $items);

                LogEditHelper::catatAksi([
                    'nama_tabel' => 'penarikan',
                    'data_id' => $penarikan->id,
                    'nama_data' => $penarikan->ulasan,
                    'aksi' => 'REQUEST',
                    'catatan' => 'Permintaan barang keluar dibuat oleh guru.' . ($penarikan->ruangan_id ? ' Ruangan: ' . optional($penarikan->ruangan)->nama_ruangan : ''),
                ]);
            });

            return redirect()->route('barang-keluar')->with('success', 'Permintaan barang keluar berhasil dikirim.');
        }

        if (! $this->stokCukupUntukItems($validated['items'])) {
            return back()->withErrors(['global' => 'Stok barang tidak mencukupi untuk barang keluar ini.'])->withInput();
        }

        DB::transaction(function () use ($validated, $user) {
            $penarikan = Penarikan::create([
                'tanggal_penarikan' => Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal_penarikan'], config('app.timezone')),
                'ulasan' => trim($validated['ulasan']),
                'status' => 'approved',
                'requested_by' => $user->id,
                'ruangan_id' => $validated['ruangan_id'] ?? null,
                'reviewed_by' => $user->id,
                'reviewed_at' => now(),
            ]);

            $items = $this->normalizedItems($validated['items']);
            $this->simpanDetailDanKurangiStok($penarikan, $items);
            $this->tambahkanStokRuanganDariItems($penarikan->ruangan_id, $items);

            LogEditHelper::catatAksi([
                'nama_tabel' => 'penarikan',
                'data_id' => $penarikan->id,
                'nama_data' => $penarikan->ulasan,
                'aksi' => 'CREATE',
                'catatan' => 'Barang keluar baru ditambahkan langsung oleh manager/admin.' . ($penarikan->ruangan_id ? ' Ruangan: ' . optional($penarikan->ruangan)->nama_ruangan : ''),
            ]);
        });

        return redirect()->route('barang-keluar')->with('success', 'Barang keluar berhasil ditambahkan.');
    }

    private function exportRiwayatData(Request $request): array
    {
        $user = $request->user();
        $statusDipilih = $this->statusDipilih($request);
        $rows = $this->filteredRiwayatQuery($request, $user, $statusDipilih)->get()->map(function (Penarikan $item, int $index) use ($user) {
            $row = [
                $index + 1,
                optional($item->tanggal_penarikan)->format('d/m/Y H:i'),
                match ($item->status) {
                    'pending' => 'Pending',
                    'rejected' => 'Ditolak',
                    default => 'Disetujui',
                },
            ];

            if ($user->isManager() || $user->isAdmin()) {
                $row[] = $item->requester?->username ?? '-';
            }

            $row[] = $item->reviewer?->username ?? '-';
            $row[] = $item->ulasan;
            $row[] = $item->detail_count;

            return $row;
        })->all();

        $headers = ['No', 'Tanggal', 'Status'];
        if ($user->isManager() || $user->isAdmin()) {
            $headers[] = 'Pengaju';
        }

        return [[...$headers, 'Ditinjau Oleh', 'Ulasan', 'Jumlah Item'], $rows];
    }

    private function filteredRiwayatQuery(Request $request, User $user, \Illuminate\Support\Collection $statusDipilih)
    {
        $query = Penarikan::query()
            ->with(['requester', 'reviewer', 'ruangan'])
            ->withCount('detail');

        if ($request->filled('cari')) {
            $cariBarang = trim((string) $request->input('cari'));
            $query->whereHas('detail.barang', function ($barangQuery) use ($cariBarang) {
                $barangQuery->where('nama_barang', 'like', '%' . $cariBarang . '%');
            });
        }

        if ($request->filled('kategori')) {
            $kategori = trim((string) $request->input('kategori'));
            $query->whereHas('detail.barang.kategori', function ($kategoriQuery) use ($kategori) {
                $kategoriQuery->where('nama_kategori', 'like', '%' . $kategori . '%');
            });
        }

        if ($request->filled('ulasan')) {
            $query->where('ulasan', 'like', '%' . trim((string) $request->input('ulasan')) . '%');
        }

        if ($request->filled('ruangan')) {
            $ruangan = trim((string) $request->input('ruangan'));
            $query->whereHas('ruangan', function ($ruanganQuery) use ($ruangan) {
                $ruanganQuery->where('nama_ruangan', 'like', '%' . $ruangan . '%');
            });
        }

        if ($statusDipilih->isNotEmpty()) {
            $query->whereIn('status', $statusDipilih->all());
        }

        if ($request->filled('mulai')) {
            $query->whereDate('tanggal_penarikan', '>=', $request->input('mulai'));
        }

        if ($request->filled('selesai')) {
            $query->whereDate('tanggal_penarikan', '<=', $request->input('selesai'));
        }

        if (($user->isManager() || $user->isAdmin()) && $request->filled('guru')) {
            $guru = trim((string) $request->input('guru'));
            $query->whereHas('requester', function ($userQuery) use ($guru) {
                $userQuery->where('username', 'like', '%' . $guru . '%');
            });
        }

        if (($user->isManager() || $user->isAdmin()) && $request->filled('ditinjau')) {
            $ditinjau = trim((string) $request->input('ditinjau'));
            $query->whereHas('reviewer', function ($userQuery) use ($ditinjau) {
                $userQuery->where('username', 'like', '%' . $ditinjau . '%');
            });
        }

        if ($user->isTeacher()) {
            $query->where('requested_by', $user->id);
        }

        return $query->orderByDesc('tanggal_penarikan')->orderByDesc('id');
    }

    private function statusDipilih(Request $request): \Illuminate\Support\Collection
    {
        return collect($request->input('status', []))
            ->filter(fn ($status) => in_array($status, ['pending', 'approved', 'rejected'], true))
            ->values();
    }

    public function edit(Request $request, int $id): View
    {
        $penarikan = Penarikan::with(['detail.barang', 'requester', 'reviewer'])->findOrFail($id);
        $this->authorizeView($request->user(), $penarikan);

        return view('pages.penarikan-edit', array_merge([
            'judul' => 'Detail Barang Keluar',
        ], $this->detailViewData($request->user(), $penarikan)));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $request->merge([
            'ruangan_id' => $this->resolveRuanganId($request),
        ]);

        $validated = $this->validatePenarikan($request);
        $penarikan = Penarikan::with('detail')->findOrFail($id);
        $user = $request->user();

        if (! $this->canEdit($user, $penarikan)) {
            abort(403);
        }

        if ($user->isTeacher() && ! $user->ruangan_id) {
            return back()->withErrors(['ruangan_id' => 'Akun guru belum punya ruangan. Pilih ruangan dulu di halaman akun.'])->withInput();
        }

        $ruanganIdBaru = $user->isTeacher() ? $user->ruangan_id : ($validated['ruangan_id'] ?? null);

        DB::transaction(function () use ($validated, $penarikan, $user, $ruanganIdBaru) {
            $tanggalLama = optional($penarikan->tanggal_penarikan)->timezone(config('app.timezone'))->format('d/m/Y H:i');
            $ulasanLama = $penarikan->ulasan;
            $ruanganLama = optional($penarikan->ruangan)->nama_ruangan;
            $detailLama = $this->detailSummary($penarikan->detail);
            $tanggalBaruCarbon = Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal_penarikan'], config('app.timezone'));
            $tanggalBaru = $tanggalBaruCarbon->format('d/m/Y H:i');
            $ulasanBaru = trim($validated['ulasan']);
            $items = $this->normalizedItems($validated['items']);

            if ($penarikan->isApproved()) {
                if (! $this->stokCukupUpdate($validated['items'], $penarikan)) {
                    abort(422, 'Stok barang tidak mencukupi untuk barang keluar ini.');
                }

                if (! $this->stokRuanganCukupUntukRollback($penarikan->ruangan_id, $this->detailToItems($penarikan->detail))) {
                    abort(422, 'Stok ruangan tidak cukup untuk memperbarui transaksi ini.');
                }

                $this->kembalikanStok($penarikan->detail);
                $this->kurangiStokRuanganDariItems($penarikan->ruangan_id, $this->detailToItems($penarikan->detail));
                $penarikan->detail()->delete();
                $penarikan->update([
                    'tanggal_penarikan' => $tanggalBaruCarbon,
                    'ulasan' => $ulasanBaru,
                    'ruangan_id' => $ruanganIdBaru,
                ]);
                $this->simpanDetailDanKurangiStok($penarikan, $items);
                $this->tambahkanStokRuanganDariItems($penarikan->ruangan_id, $items);
            } else {
                $penarikan->detail()->delete();
                $penarikan->update([
                    'tanggal_penarikan' => $tanggalBaruCarbon,
                    'ulasan' => $ulasanBaru,
                    'ruangan_id' => $ruanganIdBaru,
                ]);
                $this->simpanDetail($penarikan, $items);
            }

            $detailBaru = $this->itemsSummary($items);

            LogEditHelper::catatPerubahan([
                'nama_tabel' => 'penarikan',
                'data_id' => $penarikan->id,
                'nama_data' => $ulasanBaru,
            ], [
                ['kolom' => 'Tanggal Barang Keluar', 'lama' => $tanggalLama, 'baru' => $tanggalBaru],
                ['kolom' => 'Ulasan', 'lama' => $ulasanLama, 'baru' => $ulasanBaru],
                ['kolom' => 'Ruangan', 'lama' => $ruanganLama, 'baru' => optional($penarikan->ruangan)->nama_ruangan],
                ['kolom' => 'Detail Barang', 'lama' => $detailLama, 'baru' => $detailBaru],
            ]);
        });

        return redirect()->route('barang-keluar', ['detail' => $penarikan->id])->with('success', $user->isTeacher() ? 'Permintaan barang keluar berhasil diperbarui.' : 'Barang keluar berhasil diperbarui.');
    }

    public function hapus(Request $request, int $id): RedirectResponse
    {
        $penarikan = Penarikan::with('detail')->findOrFail($id);
        $user = $request->user();

        if (! $this->canDelete($user, $penarikan)) {
            abort(403);
        }

        $restoreStock = $request->boolean('restore_stock', true);

        try {
            DB::transaction(function () use ($penarikan, $restoreStock) {
                $namaData = $penarikan->ulasan;

                if ($penarikan->isApproved() && $restoreStock) {
                    if (! $this->stokRuanganCukupUntukRollback($penarikan->ruangan_id, $this->detailToItems($penarikan->detail))) {
                        abort(422, 'Stok ruangan tidak cukup untuk mengembalikan transaksi ini.');
                    }
                    $this->kembalikanStok($penarikan->detail);
                    $this->kurangiStokRuanganDariItems($penarikan->ruangan_id, $this->detailToItems($penarikan->detail));
                }

                $penarikan->detail()->delete();
                $penarikan->delete();

                LogEditHelper::catatAksi([
                    'nama_tabel' => 'penarikan',
                    'data_id' => $penarikan->id,
                    'nama_data' => $namaData,
                    'aksi' => 'DELETE',
                    'catatan' => $restoreStock ? 'Kembalikan stok: Ya' : 'Kembalikan stok: Tidak',
                ]);
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            if ($exception->getStatusCode() === 422) {
                return redirect()->route('barang-keluar', ['detail' => $penarikan->id])->withErrors([
                    'global' => 'Stok ruangan tidak cukup untuk mengembalikan transaksi ini.',
                ]);
            }

            throw $exception;
        }

        return redirect()->route('barang-keluar')->with('success', $user->isTeacher() ? 'Permintaan barang keluar berhasil dihapus.' : 'Barang keluar berhasil dihapus.');
    }

    public function setujui(Request $request, int $id): RedirectResponse
    {
        $penarikan = Penarikan::with('detail')->findOrFail($id);

        if (! $penarikan->isPending()) {
            return back()->with('error', 'Permintaan ini sudah diproses.');
        }

        if (! $this->stokCukupUntukItems($this->detailToItems($penarikan->detail))) {
            return back()->with('error', 'Stok barang tidak mencukupi saat approval.');
        }

        DB::transaction(function () use ($penarikan, $request) {
            $this->kurangiStokDariDetail($penarikan->detail);
            $this->tambahkanStokRuanganDariItems($penarikan->ruangan_id, $this->detailToItems($penarikan->detail));
            $penarikan->update([
                'status' => 'approved',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);

            LogEditHelper::catatAksi([
                'nama_tabel' => 'penarikan',
                'data_id' => $penarikan->id,
                'nama_data' => $penarikan->ulasan,
                'aksi' => 'APPROVE',
                'catatan' => 'Permintaan barang keluar disetujui.',
            ]);
        });

        return back()->with('success', 'Permintaan barang keluar berhasil disetujui.');
    }

    public function tolak(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $penarikan = Penarikan::findOrFail($id);

        if (! $penarikan->isPending()) {
            return back()->with('error', 'Permintaan ini sudah diproses.');
        }

        $penarikan->update([
            'status' => 'rejected',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'rejection_reason' => trim($validated['rejection_reason']),
        ]);

        LogEditHelper::catatAksi([
            'nama_tabel' => 'penarikan',
            'data_id' => $penarikan->id,
            'nama_data' => $penarikan->ulasan,
            'aksi' => 'REJECT',
            'catatan' => 'Permintaan barang keluar ditolak. Alasan: ' . trim($validated['rejection_reason']),
        ]);

        return back()->with('success', 'Permintaan barang keluar berhasil ditolak.');
    }

    private function createFormViewData(Request $request): array
    {
        return [
            'judul' => $request->user()->isTeacher() ? 'Ajukan Barang Keluar' : 'Tambah Barang Keluar',
            'barangList' => Barang::query()->orderBy('nama_barang')->get(),
            'ruanganTerpilih' => old('ruangan_id', $request->user()->ruangan_id),
            'ruanganNameTerpilih' => old('ruangan_name_display', optional($request->user()->ruangan)->nama_ruangan),
            'userRuangan' => $request->user()->ruangan,
            'items' => old('items', [
                ['barang_id' => '', 'barang_nama' => '', 'qty_baik' => 0, 'qty_kurang_baik' => 0, 'qty_rusak' => 0],
            ]),
        ];
    }

    private function resolveRuanganId(Request $request): ?int
    {
        $current = $request->input('ruangan_id');

        if (filled($current) && Ruangan::query()->whereKey($current)->exists()) {
            return (int) $current;
        }

        $name = trim((string) $request->input('ruangan_name_display', ''));

        if ($name === '' || mb_strtolower($name) === 'belum dipilih') {
            return null;
        }

        return Ruangan::query()->where('nama_ruangan', $name)->value('id');
    }

    private function detailViewData(User $user, Penarikan $penarikan): array
    {
        return [
            'transaksi' => $penarikan,
            'barangList' => Barang::query()->orderBy('nama_barang')->get(),
            'ruanganList' => Ruangan::query()->orderBy('nama_ruangan')->get(),
            'ruanganNameTerpilih' => old('ruangan_name_display', $penarikan->ruangan?->nama_ruangan ?? $user->ruangan?->nama_ruangan),
            'userRuangan' => $user->ruangan,
            'items' => old('items', $penarikan->detail->map(function (DetailPenarikan $item) {
                return [
                    'barang_id' => $item->barang_id,
                    'barang_nama' => $item->barang?->nama_barang,
                    'qty_baik' => $item->qty_baik,
                    'qty_kurang_baik' => $item->qty_kurang_baik,
                    'qty_rusak' => $item->qty_rusak,
                ];
            })->all()),
            'canEdit' => $this->canEdit($user, $penarikan),
            'canDelete' => $this->canDelete($user, $penarikan),
            'canReview' => ($user->isManager() || $user->isAdmin()) && $penarikan->isPending(),
            'showSeparateReviewSection' => ($user->isManager() || $user->isAdmin()) && $penarikan->isPending() && $this->canEdit($user, $penarikan),
        ];
    }

    private function validatePenarikan(Request $request): array
    {
        $validator = Validator::make($request->all(), [
            'tanggal_penarikan' => ['required', 'date_format:Y-m-d H:i'],
            'ulasan' => ['required', 'string', 'max:255'],
            'ruangan_id' => ['nullable', 'integer', 'exists:ruangan,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.barang_id' => ['nullable', 'integer'],
            'items.*.barang_nama' => ['nullable', 'string', 'max:255'],
            'items.*.qty_baik' => ['nullable', 'integer', 'min:0'],
            'items.*.qty_kurang_baik' => ['nullable', 'integer', 'min:0'],
            'items.*.qty_rusak' => ['nullable', 'integer', 'min:0'],
        ], [
            'tanggal_penarikan.required' => 'Tanggal barang keluar wajib diisi.',
            'ulasan.required' => 'Ulasan wajib diisi.',
            'items.required' => 'Minimal satu barang harus diisi.',
            'items.min' => 'Minimal satu barang harus diisi.',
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
                    $validator->errors()->add("items.$index.qty_baik", 'Setiap barang harus memiliki jumlah barang keluar.');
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

    private function normalizedItems(array $items): array
    {
        return collect($items)->map(function (array $item) {
            return [
                'barang_id' => $this->resolveBarangId($item),
                'qty_baik' => (int) ($item['qty_baik'] ?? 0),
                'qty_kurang_baik' => (int) ($item['qty_kurang_baik'] ?? 0),
                'qty_rusak' => (int) ($item['qty_rusak'] ?? 0),
            ];
        })->all();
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

    private function stokCukupUntukItems(array $items): bool
    {
        foreach ($this->normalizedItems($items) as $item) {
            $barang = Barang::query()->lockForUpdate()->findOrFail($item['barang_id']);
            if ($barang->stok_baik < $item['qty_baik'] || $barang->stok_kurang_baik < $item['qty_kurang_baik'] || $barang->stok_rusak < $item['qty_rusak']) {
                return false;
            }
        }

        return true;
    }

    private function stokCukupUpdate(array $items, ?Penarikan $ignore = null): bool
    {
        foreach ($this->normalizedItems($items) as $item) {
            $barang = Barang::query()->lockForUpdate()->findOrFail($item['barang_id']);
            $stokBaik = $barang->stok_baik;
            $stokKurangBaik = $barang->stok_kurang_baik;
            $stokRusak = $barang->stok_rusak;

            if ($ignore && $ignore->isApproved()) {
                $detailLama = $ignore->detail->firstWhere('barang_id', $item['barang_id']);
                $stokBaik += $detailLama?->qty_baik ?? 0;
                $stokKurangBaik += $detailLama?->qty_kurang_baik ?? 0;
                $stokRusak += $detailLama?->qty_rusak ?? 0;
            }

            if ($stokBaik < $item['qty_baik'] || $stokKurangBaik < $item['qty_kurang_baik'] || $stokRusak < $item['qty_rusak']) {
                return false;
            }
        }

        return true;
    }

    private function simpanDetail(Penarikan $penarikan, array $items): void
    {
        foreach ($items as $item) {
            $penarikan->detail()->create($item);
        }
    }

    private function simpanDetailDanKurangiStok(Penarikan $penarikan, array $items): void
    {
        foreach ($items as $item) {
            $barang = Barang::query()->lockForUpdate()->findOrFail($item['barang_id']);

            $penarikan->detail()->create($item);

            $barang->decrement('stok_baik', $item['qty_baik']);
            $barang->decrement('stok_kurang_baik', $item['qty_kurang_baik']);
            $barang->decrement('stok_rusak', $item['qty_rusak']);
        }
    }

    private function kurangiStokDariDetail($detailItems): void
    {
        foreach ($detailItems as $detail) {
            $barang = Barang::query()->lockForUpdate()->findOrFail($detail->barang_id);
            $barang->decrement('stok_baik', $detail->qty_baik);
            $barang->decrement('stok_kurang_baik', $detail->qty_kurang_baik);
            $barang->decrement('stok_rusak', $detail->qty_rusak);
        }
    }

    private function kembalikanStok($detailItems): void
    {
        foreach ($detailItems as $detail) {
            $barang = Barang::query()->lockForUpdate()->findOrFail($detail->barang_id);
            $barang->increment('stok_baik', $detail->qty_baik);
            $barang->increment('stok_kurang_baik', $detail->qty_kurang_baik);
            $barang->increment('stok_rusak', $detail->qty_rusak);
        }
    }

    private function tambahkanStokRuanganDariItems(?int $ruanganId, array $items): void
    {
        if (! $ruanganId) {
            return;
        }

        foreach ($this->normalizedItems($items) as $item) {
            $stok = StokRuangan::query()->firstOrCreate([
                'ruangan_id' => $ruanganId,
                'barang_id' => $item['barang_id'],
            ], [
                'stok_baik' => 0,
                'stok_kurang_baik' => 0,
                'stok_rusak' => 0,
            ]);

            $stok->increment('stok_baik', $item['qty_baik']);
            $stok->increment('stok_kurang_baik', $item['qty_kurang_baik']);
            $stok->increment('stok_rusak', $item['qty_rusak']);
        }
    }

    private function stokRuanganCukupUntukRollback(?int $ruanganId, array $items): bool
    {
        if (! $ruanganId) {
            return true;
        }

        foreach ($this->normalizedItems($items) as $item) {
            $stok = StokRuangan::query()->where('ruangan_id', $ruanganId)->where('barang_id', $item['barang_id'])->lockForUpdate()->first();
            if (! $stok || $stok->stok_baik < $item['qty_baik'] || $stok->stok_kurang_baik < $item['qty_kurang_baik'] || $stok->stok_rusak < $item['qty_rusak']) {
                return false;
            }
        }

        return true;
    }

    private function kurangiStokRuanganDariItems(?int $ruanganId, array $items): void
    {
        if (! $ruanganId) {
            return;
        }

        foreach ($this->normalizedItems($items) as $item) {
            $stok = StokRuangan::query()->where('ruangan_id', $ruanganId)->where('barang_id', $item['barang_id'])->lockForUpdate()->firstOrFail();
            $stok->decrement('stok_baik', $item['qty_baik']);
            $stok->decrement('stok_kurang_baik', $item['qty_kurang_baik']);
            $stok->decrement('stok_rusak', $item['qty_rusak']);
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

    private function detailToItems($detailItems): array
    {
        return collect($detailItems)->map(function ($detail) {
            return [
                'barang_id' => $detail->barang_id,
                'qty_baik' => $detail->qty_baik,
                'qty_kurang_baik' => $detail->qty_kurang_baik,
                'qty_rusak' => $detail->qty_rusak,
            ];
        })->all();
    }

    private function authorizeView($user, Penarikan $penarikan): void
    {
        if ($user->isManager() || $user->isAdmin()) {
            return;
        }

        if ($penarikan->requested_by !== $user->id) {
            abort(403);
        }
    }

    private function canEdit($user, Penarikan $penarikan): bool
    {
        if ($user->isManager() || $user->isAdmin()) {
            return true;
        }

        return false;
    }

    private function canDelete($user, Penarikan $penarikan): bool
    {
        if ($user->isManager() || $user->isAdmin()) {
            return true;
        }

        return false;
    }
}
