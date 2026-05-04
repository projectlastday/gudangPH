<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\StokOpname;
use App\Services\DocxTableExportService;
use App\Services\PdfTableExportService;
use App\Support\LogEditHelper;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StokOpnameController extends Controller
{
    private const KONDISI = [
        'baik' => 'Baik',
        'kurang_baik' => 'Kurang Baik',
        'rusak' => 'Rusak',
    ];

    public function index(Request $request): View
    {
        $kondisiDariDipilih = $this->kondisiDipilih($request, 'kondisi_dari');
        $kondisiKeDipilih = $this->kondisiDipilih($request, 'kondisi_ke');
        $barangList = Barang::query()->orderBy('nama_barang')->get();
        $barangTerpilih = $barangList->firstWhere('id', (int) $request->input('barang_preview'))
            ?? $barangList->firstWhere('id', (int) old('barang_id'))
            ?? $barangList->first();

        return view('pages.stok-opname', [
            'judul' => 'Stok Opname',
            'riwayat' => $this->filteredQuery($request, $kondisiDariDipilih, $kondisiKeDipilih)->get(),
            'daftarBarang' => Barang::query()->orderBy('nama_barang')->pluck('nama_barang')->unique()->values(),
            'daftarKondisi' => self::KONDISI,
            'kondisiDariDipilih' => $kondisiDariDipilih,
            'kondisiKeDipilih' => $kondisiKeDipilih,
            'barangList' => $barangList,
            'barangTerpilih' => $barangTerpilih,
            'showInlineForm' => $request->boolean('open_form') || $request->boolean('form') || $this->hasFormErrors(),
        ]);
    }

    public function exportDocx(Request $request, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        return $docx->download('Laporan Stok Opname', ['No', 'Tanggal', 'Barang', 'Dari Kondisi', 'Ke Kondisi', 'Qty'], $this->exportRows($request), 'stok-opname-' . now()->format('Ymd-His'));
    }

    public function exportPdf(Request $request, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        return $pdf->download('Laporan Stok Opname', ['No', 'Tanggal', 'Barang', 'Dari Kondisi', 'Ke Kondisi', 'Qty'], $this->exportRows($request), 'stok-opname-' . now()->format('Ymd-His'));
    }

    private function exportRows(Request $request): array
    {
        $kondisiDariDipilih = $this->kondisiDipilih($request, 'kondisi_dari');
        $kondisiKeDipilih = $this->kondisiDipilih($request, 'kondisi_ke');

        return $this->filteredQuery($request, $kondisiDariDipilih, $kondisiKeDipilih)->get()->map(function (StokOpname $item, int $index) {
            return [
                $index + 1,
                optional($item->tanggal_stok_opname)->format('d/m/Y H:i'),
                $item->barang?->nama_barang ?? '-',
                str($item->dari_kondisi)->replace('_', ' ')->title(),
                str($item->ke_kondisi)->replace('_', ' ')->title(),
                $item->qty,
            ];
        })->all();
    }

    public function tambah(Request $request): RedirectResponse
    {
        return redirect()->route('stok-opname', array_filter([
            'open_form' => 1,
            'barang_preview' => $request->input('barang_preview'),
        ], fn ($value) => filled($value)));
    }

    public function simpan(Request $request): RedirectResponse
    {
        $validated = $this->validateStokOpname($request);

        DB::transaction(function () use ($validated) {
            $barang = Barang::query()->lockForUpdate()->findOrFail($validated['barang_id']);
            $this->pastikanStokCukupDanKondisiValid($barang, $validated);
            $this->terapkanMutasi($barang, $validated['dari_kondisi'], $validated['ke_kondisi'], (int) $validated['qty']);

            $stokOpname = StokOpname::create([
                ...$validated,
                'tanggal_stok_opname' => Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal_stok_opname'], config('app.timezone')),
            ]);

            LogEditHelper::catatAksi([
                'nama_tabel' => 'stok_opname',
                'data_id' => $stokOpname->id,
                'nama_data' => $barang->nama_barang,
                'aksi' => 'CREATE',
                'catatan' => 'Stok opname baru ditambahkan.',
            ]);
        });

        return redirect()->route('stok-opname')->with('success', 'Stok opname berhasil ditambahkan.');
    }

    public function edit(Request $request, int $id): View
    {
        $transaksi = StokOpname::findOrFail($id);
        $barangList = Barang::query()->orderBy('nama_barang')->get();
        $barangTerpilih = $barangList->firstWhere('id', (int) $request->input('barang_preview'))
            ?? $barangList->firstWhere('id', (int) old('barang_id', $transaksi->barang_id))
            ?? $barangList->first();

        return view('pages.stok-opname-edit', [
            'judul' => 'Edit Stok Opname',
            'transaksi' => $transaksi,
            'barangList' => $barangList,
            'barangTerpilih' => $barangTerpilih,
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $validated = $this->validateStokOpname($request);
        $transaksi = StokOpname::findOrFail($id);

        DB::transaction(function () use ($validated, $transaksi) {
            $barangLama = Barang::query()->lockForUpdate()->findOrFail($transaksi->barang_id);
            $namaBarangLama = $barangLama->nama_barang;
            $tanggalLama = optional($transaksi->tanggal_stok_opname)->timezone(config('app.timezone'))->format('d/m/Y H:i');
            $dariLama = str($transaksi->dari_kondisi)->replace('_', ' ')->title();
            $keLama = str($transaksi->ke_kondisi)->replace('_', ' ')->title();
            $qtyLama = (string) $transaksi->qty;

            $this->balikkanMutasi($barangLama, $transaksi->dari_kondisi, $transaksi->ke_kondisi, $transaksi->qty);

            $barangBaru = $validated['barang_id'] == $barangLama->id
                ? $barangLama->refresh()
                : Barang::query()->lockForUpdate()->findOrFail($validated['barang_id']);

            $this->pastikanStokCukupDanKondisiValid($barangBaru, $validated);
            $this->terapkanMutasi($barangBaru, $validated['dari_kondisi'], $validated['ke_kondisi'], (int) $validated['qty']);

            $tanggalBaruCarbon = Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal_stok_opname'], config('app.timezone'));

            $transaksi->update([
                ...$validated,
                'tanggal_stok_opname' => $tanggalBaruCarbon,
            ]);

            LogEditHelper::catatPerubahan([
                'nama_tabel' => 'stok_opname',
                'data_id' => $transaksi->id,
                'nama_data' => $barangBaru->nama_barang,
            ], [
                ['kolom' => 'Tanggal', 'lama' => $tanggalLama, 'baru' => $tanggalBaruCarbon->format('d/m/Y H:i')],
                ['kolom' => 'Barang', 'lama' => $namaBarangLama, 'baru' => $barangBaru->nama_barang],
                ['kolom' => 'Dari Kondisi', 'lama' => $dariLama, 'baru' => str($validated['dari_kondisi'])->replace('_', ' ')->title()],
                ['kolom' => 'Ke Kondisi', 'lama' => $keLama, 'baru' => str($validated['ke_kondisi'])->replace('_', ' ')->title()],
                ['kolom' => 'Qty', 'lama' => $qtyLama, 'baru' => (string) $validated['qty']],
            ]);
        });

        return redirect()->route('stok-opname')->with('success', 'Stok opname berhasil diperbarui.');
    }

    public function hapus(int $id): RedirectResponse
    {
        $transaksi = StokOpname::findOrFail($id);

        DB::transaction(function () use ($transaksi) {
            $barang = Barang::query()->lockForUpdate()->findOrFail($transaksi->barang_id);
            $this->balikkanMutasi($barang, $transaksi->dari_kondisi, $transaksi->ke_kondisi, $transaksi->qty);
            $transaksi->delete();

            LogEditHelper::catatAksi([
                'nama_tabel' => 'stok_opname',
                'data_id' => $transaksi->id,
                'nama_data' => $barang->nama_barang,
                'aksi' => 'DELETE',
            ]);
        });

        return redirect()->route('stok-opname')->with('success', 'Stok opname berhasil dihapus.');
    }

    private function validateStokOpname(Request $request): array
    {
        return $request->validate([
            'barang_id' => ['required', 'integer', Rule::exists('barang', 'id')->whereNull('deleted_at')],
            'tanggal_stok_opname' => ['required', 'date_format:Y-m-d H:i'],
            'dari_kondisi' => ['required', Rule::in(array_keys(self::KONDISI))],
            'ke_kondisi' => ['required', Rule::in(array_keys(self::KONDISI))],
            'qty' => ['required', 'integer', 'min:1'],
        ], [
            'qty.min' => 'Qty harus lebih dari 0.',
        ]);
    }

    private function filteredQuery(Request $request, \Illuminate\Support\Collection $kondisiDariDipilih, \Illuminate\Support\Collection $kondisiKeDipilih)
    {
        $query = StokOpname::query()->with('barang');

        if ($request->filled('cari')) {
            $query->whereHas('barang', function ($barangQuery) use ($request) {
                $barangQuery->where('nama_barang', 'like', '%' . trim((string) $request->input('cari')) . '%');
            });
        }

        if ($kondisiDariDipilih->isNotEmpty()) {
            $query->whereIn('dari_kondisi', $kondisiDariDipilih->all());
        }

        if ($kondisiKeDipilih->isNotEmpty()) {
            $query->whereIn('ke_kondisi', $kondisiKeDipilih->all());
        }

        if ($request->filled('mulai')) {
            $query->whereDate('tanggal_stok_opname', '>=', $request->input('mulai'));
        }

        if ($request->filled('selesai')) {
            $query->whereDate('tanggal_stok_opname', '<=', $request->input('selesai'));
        }

        $arah = $request->get('arah', 'desc') === 'asc' ? 'asc' : 'desc';
        return $query->orderBy('tanggal_stok_opname', $arah)->orderBy('id', $arah);
    }

    private function kondisiDipilih(Request $request, string $field): \Illuminate\Support\Collection
    {
        return collect($request->input($field, []))
            ->filter(fn ($kondisi) => in_array($kondisi, array_keys(self::KONDISI), true))
            ->values();
    }

    private function pastikanStokCukupDanKondisiValid(Barang $barang, array $validated): void
    {
        if ($validated['dari_kondisi'] === $validated['ke_kondisi']) {
            throw ValidationException::withMessages([
                'ke_kondisi' => 'Kondisi asal dan tujuan tidak boleh sama.',
            ]);
        }

        $kolomAsal = $this->mapKondisiKeKolom($validated['dari_kondisi']);
        if ($barang->{$kolomAsal} < (int) $validated['qty']) {
            throw ValidationException::withMessages([
                'qty' => 'Stok pada kondisi asal tidak mencukupi.',
            ]);
        }
    }

    private function terapkanMutasi(Barang $barang, string $dari, string $ke, int $qty): void
    {
        $kolomAsal = $this->mapKondisiKeKolom($dari);
        $kolomTujuan = $this->mapKondisiKeKolom($ke);

        $barang->decrement($kolomAsal, $qty);
        $barang->increment($kolomTujuan, $qty);
    }

    private function balikkanMutasi(Barang $barang, string $dari, string $ke, int $qty): void
    {
        $kolomAsal = $this->mapKondisiKeKolom($dari);
        $kolomTujuan = $this->mapKondisiKeKolom($ke);

        if ($barang->{$kolomTujuan} < $qty) {
            throw ValidationException::withMessages([
                'qty' => 'Stok pada kondisi tujuan tidak cukup untuk membatalkan transaksi.',
            ]);
        }

        $barang->decrement($kolomTujuan, $qty);
        $barang->increment($kolomAsal, $qty);
    }

    private function mapKondisiKeKolom(string $kondisi): string
    {
        return match ($kondisi) {
            'baik' => 'stok_baik',
            'kurang_baik' => 'stok_kurang_baik',
            'rusak' => 'stok_rusak',
        };
    }

    private function hasFormErrors(): bool
    {
        return collect(['barang_id', 'tanggal_stok_opname', 'dari_kondisi', 'ke_kondisi', 'qty'])
            ->contains(fn (string $field) => session('errors')?->has($field));
    }
}
