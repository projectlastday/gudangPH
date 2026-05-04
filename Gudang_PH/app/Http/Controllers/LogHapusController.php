<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\DetailBarangMasuk;
use App\Models\DetailPenarikan;
use App\Models\Kategori;
use App\Models\Penarikan;
use App\Models\Ruangan;
use App\Services\DocxTableExportService;
use App\Services\PdfTableExportService;
use App\Support\LogEditHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LogHapusController extends Controller
{
    public function index(Request $request): View
    {
        return view('pages.log-hapus', [
            'judul' => 'Log Hapus',
            'data' => $this->siapkanDataLog($this->filteredQuery($request)->get()),
            'daftarData' => $this->baseQuery()->orderBy('nama_data')->pluck('nama_data')->filter()->unique()->values(),
            'daftarPelaku' => $this->baseQuery()->with('user:id,username')->get()->map(fn (AuditLog $log) => $log->user?->username)->filter()->unique()->sort()->values(),
        ]);
    }

    public function exportDocx(Request $request, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        return $docx->download('Laporan Log Hapus', ['No', 'Tanggal', 'Pelaku', 'Tipe', 'Data'], $this->exportRows($request), 'log-hapus-' . now()->format('Ymd-His'));
    }

    public function exportPdf(Request $request, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        return $pdf->download('Laporan Log Hapus', ['No', 'Tanggal', 'Pelaku', 'Tipe', 'Data'], $this->exportRows($request), 'log-hapus-' . now()->format('Ymd-His'));
    }

    private function exportRows(Request $request): array
    {
        return $this->siapkanDataLog($this->filteredQuery($request)->get())->map(function (AuditLog $item, int $index) {
            return [
                $index + 1,
                optional($item->created_at)->format('d/m/Y H:i'),
                $item->user?->username ?? '-',
                str($item->nama_tabel)->replace('_', ' ')->title(),
                $item->nama_data,
            ];
        })->all();
    }

    public function pulihkanSemua(): RedirectResponse
    {
        $jumlahDipulihkan = 0;

        foreach (Kategori::onlyTrashed()->get() as $kategori) {
            $kategori->restore();
            $jumlahDipulihkan++;

            LogEditHelper::catatAksi([
                'nama_tabel' => 'kategori',
                'data_id' => $kategori->id,
                'nama_data' => $kategori->nama_kategori,
                'aksi' => 'RESTORE',
            ]);
        }

        foreach (Ruangan::onlyTrashed()->get() as $ruangan) {
            $ruangan->restore();
            $jumlahDipulihkan++;

            LogEditHelper::catatAksi([
                'nama_tabel' => 'ruangan',
                'data_id' => $ruangan->id,
                'nama_data' => $ruangan->nama_ruangan,
                'aksi' => 'RESTORE',
            ]);
        }

        foreach (Barang::onlyTrashed()->get() as $barang) {
            $barang->restore();
            $jumlahDipulihkan++;

            LogEditHelper::catatAksi([
                'nama_tabel' => 'barang',
                'data_id' => $barang->id,
                'nama_data' => $barang->nama_barang,
                'aksi' => 'RESTORE',
            ]);
        }

        foreach (BarangMasuk::onlyTrashed()->get() as $barangMasuk) {
            $this->pulihkanBarangMasukInternal($barangMasuk);
            $jumlahDipulihkan++;
        }

        foreach (Penarikan::onlyTrashed()->get() as $penarikan) {
            if (! $this->bisaPulihkanPenarikan($penarikan)) {
                continue;
            }

            $this->pulihkanPenarikanInternal($penarikan);
            $jumlahDipulihkan++;
        }

        $pesan = $jumlahDipulihkan > 0
            ? 'Data berhasil dipulihkan semua.'
            : 'Tidak ada data yang bisa dipulihkan.';

        return redirect()->route('log-hapus')->with('success', $pesan);
    }

    public function pulihkanKategori(int $id): RedirectResponse
    {
        $kategori = Kategori::onlyTrashed()->find($id);

        if (! $kategori) {
            return redirect()->route('log-hapus')->with('success', 'Kategori sudah dipulihkan sebelumnya.');
        }

        $kategori->restore();

        LogEditHelper::catatAksi([
            'nama_tabel' => 'kategori',
            'data_id' => $kategori->id,
            'nama_data' => $kategori->nama_kategori,
            'aksi' => 'RESTORE',
        ]);

        return redirect()->route('log-hapus')->with('success', 'Kategori berhasil dipulihkan.');
    }

    public function pulihkanRuangan(int $id): RedirectResponse
    {
        $ruangan = Ruangan::onlyTrashed()->find($id);

        if (! $ruangan) {
            return redirect()->route('log-hapus')->with('success', 'Ruangan sudah dipulihkan sebelumnya.');
        }

        $ruangan->restore();

        LogEditHelper::catatAksi([
            'nama_tabel' => 'ruangan',
            'data_id' => $ruangan->id,
            'nama_data' => $ruangan->nama_ruangan,
            'aksi' => 'RESTORE',
        ]);

        return redirect()->route('log-hapus')->with('success', 'Ruangan berhasil dipulihkan.');
    }

    public function pulihkanBarang(int $id): RedirectResponse
    {
        $barang = Barang::onlyTrashed()->find($id);

        if (! $barang) {
            return redirect()->route('log-hapus')->with('success', 'Barang sudah dipulihkan sebelumnya.');
        }

        $barang->restore();

        LogEditHelper::catatAksi([
            'nama_tabel' => 'barang',
            'data_id' => $barang->id,
            'nama_data' => $barang->nama_barang,
            'aksi' => 'RESTORE',
        ]);

        return redirect()->route('log-hapus')->with('success', 'Barang berhasil dipulihkan.');
    }

    public function hapusKategori(int $id): RedirectResponse
    {
        $kategori = Kategori::onlyTrashed()->find($id);

        if (! $kategori) {
            return redirect()->route('log-hapus')->with('success', 'Kategori sudah dihapus permanen sebelumnya.');
        }

        AuditLog::query()
            ->where('nama_tabel', 'kategori')
            ->where('data_id', $kategori->id)
            ->where('aksi', 'DELETE')
            ->delete();

        $kategori->forceDelete();

        return redirect()->route('log-hapus')->with('success', 'Kategori berhasil dihapus permanen.');
    }

    public function hapusRuangan(int $id): RedirectResponse
    {
        $ruangan = Ruangan::onlyTrashed()->find($id);

        if (! $ruangan) {
            return redirect()->route('log-hapus')->with('success', 'Ruangan sudah dihapus permanen sebelumnya.');
        }

        AuditLog::query()
            ->where('nama_tabel', 'ruangan')
            ->where('data_id', $ruangan->id)
            ->where('aksi', 'DELETE')
            ->delete();

        $ruangan->forceDelete();

        return redirect()->route('log-hapus')->with('success', 'Ruangan berhasil dihapus permanen.');
    }

    public function hapusBarang(int $id): RedirectResponse
    {
        $barang = Barang::onlyTrashed()->find($id);

        if (! $barang) {
            return redirect()->route('log-hapus')->with('success', 'Barang sudah dihapus permanen sebelumnya.');
        }

        AuditLog::query()
            ->where('nama_tabel', 'barang')
            ->where('data_id', $barang->id)
            ->where('aksi', 'DELETE')
            ->delete();

        $barang->forceDelete();

        return redirect()->route('log-hapus')->with('success', 'Barang berhasil dihapus permanen.');
    }

    public function pulihkanBarangMasuk(int $id): RedirectResponse
    {
        $barangMasuk = BarangMasuk::onlyTrashed()->find($id);

        if (! $barangMasuk) {
            return redirect()->route('log-hapus')->with('success', 'Barang masuk sudah dipulihkan sebelumnya.');
        }

        $this->pulihkanBarangMasukInternal($barangMasuk);

        return redirect()->route('log-hapus')->with('success', 'Barang masuk berhasil dipulihkan.');
    }

    public function hapusBarangMasuk(int $id): RedirectResponse
    {
        $barangMasuk = BarangMasuk::onlyTrashed()->find($id);

        if (! $barangMasuk) {
            return redirect()->route('log-hapus')->with('success', 'Barang masuk sudah dihapus permanen sebelumnya.');
        }

        AuditLog::query()
            ->where('nama_tabel', 'barang_masuk')
            ->where('data_id', $barangMasuk->id)
            ->where('aksi', 'DELETE')
            ->delete();

        DetailBarangMasuk::onlyTrashed()->where('barang_masuk_id', $barangMasuk->id)->forceDelete();
        $barangMasuk->forceDelete();

        return redirect()->route('log-hapus')->with('success', 'Barang masuk berhasil dihapus permanen.');
    }

    public function pulihkanPenarikan(int $id): RedirectResponse
    {
        $penarikan = Penarikan::onlyTrashed()->find($id);

        if (! $penarikan) {
            return redirect()->route('log-hapus')->with('success', 'Barang keluar sudah dipulihkan sebelumnya.');
        }

        if (! $this->bisaPulihkanPenarikan($penarikan)) {
            return redirect()->route('log-hapus')->with('error', 'Stok tidak cukup untuk memulihkan barang keluar ini.');
        }

        $this->pulihkanPenarikanInternal($penarikan);

        return redirect()->route('log-hapus')->with('success', 'Barang keluar berhasil dipulihkan.');
    }

    public function hapusPenarikan(int $id): RedirectResponse
    {
        $penarikan = Penarikan::onlyTrashed()->find($id);

        if (! $penarikan) {
            return redirect()->route('log-hapus')->with('success', 'Barang keluar sudah dihapus permanen sebelumnya.');
        }

        AuditLog::query()
            ->where('nama_tabel', 'penarikan')
            ->where('data_id', $penarikan->id)
            ->where('aksi', 'DELETE')
            ->delete();

        DetailPenarikan::onlyTrashed()->where('penarikan_id', $penarikan->id)->forceDelete();
        $penarikan->forceDelete();

        return redirect()->route('log-hapus')->with('success', 'Barang keluar berhasil dihapus permanen.');
    }

    private function baseQuery()
    {
        return AuditLog::query()
            ->with('user')
            ->where('aksi', 'DELETE')
            ->where('nama_tabel', '!=', 'akun');
    }

    private function filteredQuery(Request $request)
    {
        $query = $this->baseQuery();

        if ($request->filled('cari')) {
            $query->where('nama_data', 'like', '%' . trim((string) $request->input('cari')) . '%');
        }

        if ($request->filled('pelaku')) {
            $pelaku = trim((string) $request->input('pelaku'));
            $query->whereHas('user', function (Builder $builder) use ($pelaku) {
                $builder->where('username', 'like', '%' . $pelaku . '%');
            });
        }

        $tipeDipilih = collect($request->input('tipe', []))
            ->filter(fn ($item) => filled($item))
            ->values();

        if ($tipeDipilih->isNotEmpty()) {
            $query->whereIn('nama_tabel', $tipeDipilih->all());
        }

        if ($request->filled('mulai')) {
            $query->whereDate('created_at', '>=', $request->input('mulai'));
        }

        if ($request->filled('selesai')) {
            $query->whereDate('created_at', '<=', $request->input('selesai'));
        }

        $arah = $request->get('arah', 'desc') === 'asc' ? 'asc' : 'desc';
        return $query->orderBy('created_at', $arah)->orderBy('id', $arah);
    }

    private function siapkanDataLog(Collection $data): Collection
    {
        $kategoriAktif = Kategori::onlyTrashed()->pluck('id')->flip();
        $ruanganAktif = Ruangan::onlyTrashed()->pluck('id')->flip();
        $barangAktif = Barang::onlyTrashed()->pluck('id')->flip();
        $barangMasukAktif = BarangMasuk::onlyTrashed()->pluck('id')->flip();
        $penarikanAktif = Penarikan::onlyTrashed()->pluck('id')->flip();

        return $data
            ->filter(function (AuditLog $item) use ($kategoriAktif, $ruanganAktif, $barangAktif, $barangMasukAktif, $penarikanAktif) {
                return match ($item->nama_tabel) {
                    'kategori' => $kategoriAktif->has($item->data_id),
                    'ruangan' => $ruanganAktif->has($item->data_id),
                    'barang' => $barangAktif->has($item->data_id),
                    'barang_masuk' => $barangMasukAktif->has($item->data_id),
                    'penarikan' => $penarikanAktif->has($item->data_id),
                    default => true,
                };
            })
            ->map(function (AuditLog $item) use ($kategoriAktif, $ruanganAktif, $barangAktif, $barangMasukAktif, $penarikanAktif) {
                $item->bisa_dipulihkan = match ($item->nama_tabel) {
                    'kategori' => $kategoriAktif->has($item->data_id),
                    'ruangan' => $ruanganAktif->has($item->data_id),
                    'barang' => $barangAktif->has($item->data_id),
                    'barang_masuk' => $barangMasukAktif->has($item->data_id),
                    'penarikan' => $penarikanAktif->has($item->data_id),
                    default => false,
                };

                return $item;
            })
            ->values();
    }

    private function bisaPulihkanPenarikan(Penarikan $penarikan): bool
    {
        if ($penarikan->status !== 'approved' || ! $this->restorePenarikanPerluKurangiStok($penarikan->id)) {
            return true;
        }

        $detailList = DetailPenarikan::onlyTrashed()->where('penarikan_id', $penarikan->id)->get();

        foreach ($detailList as $detail) {
            $barang = Barang::query()->find($detail->barang_id);

            if (! $barang) {
                return false;
            }

            if ($barang->stok_baik < $detail->qty_baik || $barang->stok_kurang_baik < $detail->qty_kurang_baik || $barang->stok_rusak < $detail->qty_rusak) {
                return false;
            }
        }

        return true;
    }

    private function pulihkanBarangMasukInternal(BarangMasuk $barangMasuk): void
    {
        DB::transaction(function () use ($barangMasuk) {
            $detailList = DetailBarangMasuk::onlyTrashed()->where('barang_masuk_id', $barangMasuk->id)->get();

            if ($this->restoreBarangMasukPerluTambahStok($barangMasuk->id)) {
                foreach ($detailList as $detail) {
                    $barang = Barang::query()->lockForUpdate()->findOrFail($detail->barang_id);
                    $barang->increment('stok_baik', $detail->qty_baik);
                    $barang->increment('stok_kurang_baik', $detail->qty_kurang_baik);
                    $barang->increment('stok_rusak', $detail->qty_rusak);
                }
            }

            $barangMasuk->restore();
            DetailBarangMasuk::onlyTrashed()->where('barang_masuk_id', $barangMasuk->id)->restore();

            LogEditHelper::catatAksi([
                'nama_tabel' => 'barang_masuk',
                'data_id' => $barangMasuk->id,
                'nama_data' => $barangMasuk->sumber_toko,
                'aksi' => 'RESTORE',
            ]);
        });
    }

    private function pulihkanPenarikanInternal(Penarikan $penarikan): void
    {
        DB::transaction(function () use ($penarikan) {
            $detailList = DetailPenarikan::onlyTrashed()->where('penarikan_id', $penarikan->id)->get();

            if ($penarikan->status === 'approved' && $this->restorePenarikanPerluKurangiStok($penarikan->id)) {
                foreach ($detailList as $detail) {
                    $barang = Barang::query()->lockForUpdate()->findOrFail($detail->barang_id);
                    $barang->decrement('stok_baik', $detail->qty_baik);
                    $barang->decrement('stok_kurang_baik', $detail->qty_kurang_baik);
                    $barang->decrement('stok_rusak', $detail->qty_rusak);
                }
            }

            $penarikan->restore();
            DetailPenarikan::onlyTrashed()->where('penarikan_id', $penarikan->id)->restore();

            LogEditHelper::catatAksi([
                'nama_tabel' => 'penarikan',
                'data_id' => $penarikan->id,
                'nama_data' => $penarikan->ulasan,
                'aksi' => 'RESTORE',
            ]);
        });
    }

    private function restoreBarangMasukPerluTambahStok(int $barangMasukId): bool
    {
        $deleteLog = AuditLog::query()
            ->where('nama_tabel', 'barang_masuk')
            ->where('data_id', $barangMasukId)
            ->where('aksi', 'DELETE')
            ->latest('id')
            ->first();

        return ! str_contains((string) $deleteLog?->catatan, 'Kembalikan stok: Tidak');
    }

    private function restorePenarikanPerluKurangiStok(int $penarikanId): bool
    {
        $deleteLog = AuditLog::query()
            ->where('nama_tabel', 'penarikan')
            ->where('data_id', $penarikanId)
            ->where('aksi', 'DELETE')
            ->latest('id')
            ->first();

        return str_contains((string) $deleteLog?->catatan, 'Kembalikan stok: Ya');
    }
}
