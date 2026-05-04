<?php

namespace App\Http\Controllers;

use App\Models\Barang;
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
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RuanganController extends Controller
{
    public function index(Request $request): View
    {
        $detailRuangan = null;
        $detailViewData = [];
        $detailId = (int) $request->input('detail', 0);

        if ($detailId > 0) {
            $detailRuangan = Ruangan::with(['pic'])->find($detailId);

            if ($detailRuangan) {
                [, $detailViewData] = $this->detailViewData($detailRuangan->id);
            }
        }

        $query = $this->filteredQuery($request);

        return view('pages.ruangan', array_merge([
            'judul' => 'Ruangan',
            'data' => $query->get(),
            'detailId' => $detailId,
            'detailRuangan' => $detailRuangan,
            'daftarRuangan' => Ruangan::query()->orderBy('nama_ruangan')->pluck('nama_ruangan')->unique()->values(),
            'daftarPic' => User::query()->orderBy('username')->pluck('username')->unique()->values(),
            'daftarBarang' => Barang::query()->orderBy('nama_barang')->pluck('nama_barang')->unique()->values(),
            'picList' => User::query()->orderBy('username')->get(),
            'tipeOptions' => Ruangan::TIPE_OPTIONS,
        ], $detailViewData));
    }

    public function tambah(): RedirectResponse
    {
        return redirect()->route('ruangan', ['open_form' => 1]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $request->merge([
            'pic_user_id' => $this->resolvePicUserId($request),
        ]);

        $validated = $this->validateRuangan($request);
        $ruangan = DB::transaction(function () use ($validated) {
            $ruangan = Ruangan::create([
                'nama_ruangan' => trim($validated['nama_ruangan']),
                'tipe_ruangan' => $validated['tipe_ruangan'],
                'pic_user_id' => null,
                'created_at' => Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal'], config('app.timezone')),
            ]);

            $this->syncRuanganPic($ruangan, $validated['pic_user_id'] ?? null);

            return $ruangan->fresh('pic');
        });

        LogEditHelper::catatAksi([
            'nama_tabel' => 'ruangan',
            'data_id' => $ruangan->id,
            'nama_data' => $ruangan->nama_ruangan,
            'aksi' => 'CREATE',
            'catatan' => 'Ruangan baru ditambahkan. Tipe: ' . $ruangan->tipeLabel(),
        ]);

        return redirect()->route('ruangan')->with('success', 'Ruangan berhasil ditambahkan.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $request->merge([
            'pic_user_id' => $this->resolvePicUserId($request),
        ]);

        $validated = $this->validateRuangan($request);
        $ruangan = Ruangan::with('pic')->findOrFail($id);
        $namaLama = $ruangan->nama_ruangan;
        $tipeLama = $ruangan->tipeLabel();
        $picLama = $ruangan->pic?->username ?? '-';
        $tanggalLama = optional($ruangan->created_at)->timezone(config('app.timezone'))->format('d/m/Y H:i');

        $tanggalBaru = Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal'], config('app.timezone'));
        DB::transaction(function () use ($ruangan, $validated, $tanggalBaru) {
            $ruangan->update([
                'nama_ruangan' => trim($validated['nama_ruangan']),
                'tipe_ruangan' => $validated['tipe_ruangan'],
                'created_at' => $tanggalBaru,
            ]);

            $this->syncRuanganPic($ruangan, $validated['pic_user_id'] ?? null);
        });
        $ruangan->refresh()->load('pic');

        LogEditHelper::catatPerubahan([
            'nama_tabel' => 'ruangan',
            'data_id' => $ruangan->id,
            'nama_data' => $ruangan->nama_ruangan,
        ], [
            ['kolom' => 'Nama Ruangan', 'lama' => $namaLama, 'baru' => $ruangan->nama_ruangan],
            ['kolom' => 'Tipe Ruangan', 'lama' => $tipeLama, 'baru' => $ruangan->tipeLabel()],
            ['kolom' => 'PIC', 'lama' => $picLama, 'baru' => $ruangan->pic?->username ?? '-'],
            ['kolom' => 'Tanggal', 'lama' => $tanggalLama, 'baru' => $tanggalBaru->format('d/m/Y H:i')],
        ]);

        return redirect()->route('ruangan', ['detail' => $ruangan->id])->with('success', 'Ruangan berhasil diperbarui.');
    }

    public function hapus(Request $request, int $id): RedirectResponse
    {
        $ruangan = Ruangan::with(['stok.barang'])->findOrFail($id);
        $restoreStock = $request->boolean('restore_stock', true);

        DB::transaction(function () use ($ruangan, $restoreStock) {
            if ($restoreStock) {
                foreach ($ruangan->stok as $stokRuangan) {
                    $barang = $stokRuangan->barang;
                    if (! $barang) {
                        continue;
                    }

                    $barang->increment('stok_baik', (int) $stokRuangan->stok_baik);
                    $barang->increment('stok_kurang_baik', (int) $stokRuangan->stok_kurang_baik);
                    $barang->increment('stok_rusak', (int) $stokRuangan->stok_rusak);
                    $stokRuangan->update([
                        'stok_baik' => 0,
                        'stok_kurang_baik' => 0,
                        'stok_rusak' => 0,
                    ]);
                }
            }

            User::query()->where('ruangan_id', $ruangan->id)->update(['ruangan_id' => null]);
            $ruangan->update(['pic_user_id' => null]);
            $ruangan->delete();

            LogEditHelper::catatAksi([
                'nama_tabel' => 'ruangan',
                'data_id' => $ruangan->id,
                'nama_data' => $ruangan->nama_ruangan,
                'aksi' => 'DELETE',
                'catatan' => $restoreStock ? 'Kembalikan stok: Ya' : 'Kembalikan stok: Tidak',
            ]);
        });

        return redirect()->route('ruangan')->with('success', 'Ruangan berhasil dihapus.');
    }

    public function exportDocx(Request $request, DocxTableExportService $exportService)
    {
        return $exportService->download('Laporan Ruangan', ['No', 'Nama Ruangan', 'Tipe', 'Penanggung Jawab (PIC)', 'Jumlah Stok Barang'], $this->exportRows($request), 'ruangan-' . now()->format('Ymd-His'));
    }

    public function exportPdf(Request $request, PdfTableExportService $exportService)
    {
        return $exportService->download('Laporan Ruangan', ['No', 'Nama Ruangan', 'Tipe', 'Penanggung Jawab (PIC)', 'Jumlah Stok Barang'], $this->exportRows($request), 'ruangan-' . now()->format('Ymd-His'));
    }

    public function exportDetailStokDocx(int $id, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        [$ruangan, $data] = $this->detailViewData($id);
        $rows = $data['barangList']->map(fn ($stok, $index) => [
            $index + 1,
            $stok->barang?->kategori?->nama_kategori ?? '-',
            $stok->barang?->nama_barang ?? '-',
            $stok->stok_baik,
            $stok->stok_kurang_baik,
            $stok->stok_rusak,
            $stok->total(),
        ])->toArray();

        return $docx->download('Stok Ruangan: ' . $ruangan->nama_ruangan, ['No', 'Kategori', 'Barang', 'Baik', 'Kurang Baik', 'Rusak', 'Total'], $rows, 'stok-ruangan-' . Str::slug($ruangan->nama_ruangan) . '-' . now()->format('Ymd-His'));
    }

    public function exportDetailStokPdf(int $id, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        [$ruangan, $data] = $this->detailViewData($id);
        $rows = $data['barangList']->map(fn ($stok, $index) => [
            $index + 1,
            $stok->barang?->kategori?->nama_kategori ?? '-',
            $stok->barang?->nama_barang ?? '-',
            $stok->stok_baik,
            $stok->stok_kurang_baik,
            $stok->stok_rusak,
            $stok->total(),
        ])->toArray();

        return $pdf->download('Stok Ruangan: ' . $ruangan->nama_ruangan, ['No', 'Kategori', 'Barang', 'Baik', 'Kurang Baik', 'Rusak', 'Total'], $rows, 'stok-ruangan-' . Str::slug($ruangan->nama_ruangan) . '-' . now()->format('Ymd-His'));
    }

    public function exportDetailRiwayatDocx(int $id, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        [$ruangan, $data] = $this->detailViewData($id);
        $rows = $data['riwayatKeluar']->map(fn ($item, $index) => [
            $index + 1,
            optional($item->tanggal_penarikan)->timezone(config('app.timezone'))->format('d/m/Y H:i'),
            $item->requester?->username ?? '-',
            ucfirst($item->status),
            $item->ulasan,
            $item->detail->count() . ' barang',
        ])->toArray();

        return $docx->download('Riwayat Keluar: ' . $ruangan->nama_ruangan, ['No', 'Tanggal', 'Pengaju', 'Status', 'Ulasan', 'Jumlah'], $rows, 'riwayat-keluar-' . Str::slug($ruangan->nama_ruangan) . '-' . now()->format('Ymd-His'));
    }

    public function exportDetailRiwayatPdf(int $id, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        [$ruangan, $data] = $this->detailViewData($id);
        $rows = $data['riwayatKeluar']->map(fn ($item, $index) => [
            $index + 1,
            optional($item->tanggal_penarikan)->timezone(config('app.timezone'))->format('d/m/Y H:i'),
            $item->requester?->username ?? '-',
            ucfirst($item->status),
            $item->ulasan,
            $item->detail->count() . ' barang',
        ])->toArray();

        return $pdf->download('Riwayat Keluar: ' . $ruangan->nama_ruangan, ['No', 'Tanggal', 'Pengaju', 'Status', 'Ulasan', 'Jumlah'], $rows, 'riwayat-keluar-' . Str::slug($ruangan->nama_ruangan) . '-' . now()->format('Ymd-His'));
    }

    private function exportRows(Request $request): array
    {
        return $this->filteredQuery($request)->get()->map(function (Ruangan $item, int $index) {
            return [
                $index + 1,
                $item->nama_ruangan,
                $item->tipeLabel(),
                $item->pic?->username ?? '-',
                $item->stok_count,
            ];
        })->all();
    }

    private function resolvePicUserId(Request $request): ?int
    {
        $current = $request->input('pic_user_id');

        if (filled($current) && User::query()->whereKey($current)->exists()) {
            return (int) $current;
        }

        $name = trim((string) $request->input('pic_user_name_display', ''));

        if ($name === '' || mb_strtolower($name) === 'belum dipilih') {
            return null;
        }

        return User::query()->where('username', $name)->value('id');
            
    }

    private function validateRuangan(Request $request): array
    {
        return $request->validate([
            'nama_ruangan' => ['required', 'string', 'max:255'],
            'tipe_ruangan' => ['required', 'string'],
            'pic_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'tanggal' => ['required', 'date_format:Y-m-d H:i'],
        ], [
            'nama_ruangan.required' => 'Nama ruangan wajib diisi.',
            'tipe_ruangan.required' => 'Tipe ruangan wajib dipilih.',
            'tanggal.required' => 'Tanggal wajib diisi.',
        ]);
    }

    private function syncRuanganPic(Ruangan $ruangan, ?int $userId): void
    {
        $ruangan->refresh();
        $userId = $userId ?: null;
        $picLamaId = $ruangan->pic_user_id;

        if ($picLamaId && $picLamaId !== $userId) {
            User::query()->where('id', $picLamaId)->where('ruangan_id', $ruangan->id)->update(['ruangan_id' => null]);
        }

        if ($userId) {
            $userBaru = User::query()->find($userId);
            $ruanganLamaUser = $userBaru?->ruangan_id;

            if ($ruanganLamaUser && $ruanganLamaUser !== $ruangan->id) {
                Ruangan::query()->where('id', $ruanganLamaUser)->where('pic_user_id', $userId)->update(['pic_user_id' => null]);
            }

            if ($ruangan->pic_user_id && $ruangan->pic_user_id !== $userId) {
                User::query()->where('id', $ruangan->pic_user_id)->update(['ruangan_id' => null]);
            }

            User::query()->where('ruangan_id', $ruangan->id)->where('id', '!=', $userId)->update(['ruangan_id' => null]);
            $userBaru?->update(['ruangan_id' => $ruangan->id]);
            $ruangan->update(['pic_user_id' => $userId]);

            return;
        }

        $ruangan->update(['pic_user_id' => null]);
    }

    private function filteredQuery(Request $request)
    {
        return Ruangan::query()
            ->with('pic')
            ->withCount('stok')
            ->when($request->filled('cari'), function ($query) use ($request) {
                $query->where('nama_ruangan', 'like', '%' . trim((string) $request->input('cari')) . '%');
            })
            ->when($request->filled('pic'), function ($query) use ($request) {
                $pic = trim((string) $request->input('pic'));
                $query->whereHas('pic', fn ($userQuery) => $userQuery->where('username', 'like', '%' . $pic . '%'));
            })
            ->when($request->filled('barang'), function ($query) use ($request) {
                $barang = trim((string) $request->input('barang'));
                $query->whereHas('stok.barang', fn ($barangQuery) => $barangQuery->where('nama_barang', 'like', '%' . $barang . '%'));
            })
            ->when($request->filled('mulai'), fn ($query) => $query->whereDate('created_at', '>=', $request->input('mulai')))
            ->when($request->filled('selesai'), fn ($query) => $query->whereDate('created_at', '<=', $request->input('selesai')))
            ->orderBy('nama_ruangan');
    }

    private function detailViewData(int $id): array
    {
        $ruangan = Ruangan::with(['pic', 'stok.barang.kategori'])->findOrFail($id);

        $barangList = $ruangan->stok
            ->filter(fn (StokRuangan $stok) => $stok->total() > 0)
            ->sortBy(fn (StokRuangan $stok) => $stok->barang?->nama_barang)
            ->values();

        $riwayatKeluar = Penarikan::query()
            ->with(['requester', 'reviewer', 'detail.barang'])
            ->where('ruangan_id', $ruangan->id)
            ->orderByDesc('tanggal_penarikan')
            ->get();

        $riwayatMutasiMasuk = $ruangan->mutasiTujuan()->with(['asal', 'tujuan', 'detail.barang', 'pembuat'])->orderByDesc('tanggal_mutasi')->get();
        $riwayatMutasiKeluar = $ruangan->mutasiAsal()->with(['asal', 'tujuan', 'detail.barang', 'pembuat'])->orderByDesc('tanggal_mutasi')->get();

        return [$ruangan, [
            'ruangan' => $ruangan,
            'barangList' => $barangList,
            'riwayatKeluar' => $riwayatKeluar,
            'riwayatMutasiMasuk' => $riwayatMutasiMasuk,
            'riwayatMutasiKeluar' => $riwayatMutasiKeluar,
        ]];
    }
}
