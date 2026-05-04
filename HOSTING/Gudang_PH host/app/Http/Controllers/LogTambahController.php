<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\DocxTableExportService;
use App\Services\PdfTableExportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LogTambahController extends Controller
{
    public function index(Request $request): View
    {
        $tipeDipilih = collect($request->input('tipe', []))
            ->filter(fn ($item) => filled($item))
            ->values();
        $aksiDipilih = collect($request->input('aksi', []))
            ->filter(fn ($item) => filled($item))
            ->values();

        return view('pages.log-tambah', [
            'judul' => 'Log Tambah',
            'data' => $this->filteredQuery($request)->get(),
            'tipeDipilih' => $tipeDipilih,
            'aksiDipilih' => $aksiDipilih,
            'daftarData' => $this->baseQuery()->orderBy('nama_data')->pluck('nama_data')->filter()->unique()->values(),
            'daftarPelaku' => $this->baseQuery()->with('user:id,username')->get()->map(fn (AuditLog $log) => $log->user?->username)->filter()->unique()->sort()->values(),
        ]);
    }

    public function exportDocx(Request $request, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        return $docx->download('Laporan Log Tambah', ['No', 'Tanggal', 'Pelaku', 'Tipe', 'Aksi', 'Data'], $this->exportRows($request), 'log-tambah-' . now()->format('Ymd-His'));
    }

    public function exportPdf(Request $request, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        return $pdf->download('Laporan Log Tambah', ['No', 'Tanggal', 'Pelaku', 'Tipe', 'Aksi', 'Data'], $this->exportRows($request), 'log-tambah-' . now()->format('Ymd-His'));
    }

    private function exportRows(Request $request): array
    {
        return $this->filteredQuery($request)->get()->map(function (AuditLog $item, int $index) {
            return [
                $index + 1,
                optional($item->created_at)->format('d/m/Y H:i'),
                $item->user?->username ?? '-',
                str($item->nama_tabel)->replace('_', ' ')->title(),
                match ($item->aksi) {
                    'CREATE' => 'Tambah',
                    'REQUEST' => 'Permintaan',
                    'APPROVE' => 'Setujui',
                    'REJECT' => 'Tolak',
                    default => $item->aksi,
                },
                $item->nama_data,
            ];
        })->all();
    }

    private function baseQuery()
    {
        return AuditLog::query()
            ->with('user')
            ->where('nama_tabel', '!=', 'akun')
            ->whereIn('aksi', ['CREATE', 'REQUEST', 'APPROVE', 'REJECT']);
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

        $aksiDipilih = collect($request->input('aksi', []))
            ->filter(fn ($item) => filled($item))
            ->values();

        if ($aksiDipilih->isNotEmpty()) {
            $query->whereIn('aksi', $aksiDipilih->all());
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
}
