<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\Ruangan;
use App\Models\User;
use App\Support\SystemRoleRegistry;
use App\Services\DocxTableExportService;
use App\Services\PdfTableExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminAkunController extends Controller
{
    public function index(Request $request): View
    {
        $roleDipilih = collect((array) $request->input('role', []))
            ->filter()
            ->values();

        $query = $this->filteredAkunQuery($request, $roleDipilih);

        $daftarUsername = User::query()
            ->orderBy('username')
            ->pluck('username')
            ->unique()
            ->values();

        $daftarEmail = User::query()
            ->orderBy('email')
            ->get()
            ->map(function (User $user) {
                return str_ends_with((string) $user->email, '@pending.local') ? null : $user->email;
            })
            ->filter()
            ->unique()
            ->values();

        return view('pages.admin-akun', [
            'judul' => 'Akun',
            'akunList' => $query->get(),
            'daftarUsername' => $daftarUsername,
            'daftarEmail' => $daftarEmail,
            'roleDipilih' => $roleDipilih,
            'roles' => Role::query()->orderByDesc('is_system')->orderBy('name')->get(),
            'ruanganList' => Ruangan::query()->orderBy('nama_ruangan')->get(),
        ]);
    }

    public function exportDocx(Request $request, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        return $docx->download('Laporan Akun', ['No', 'Dibuat', 'Username', 'Email', 'Role'], $this->exportAkunRows($request), 'akun-' . now()->format('Ymd-His'));
    }

    public function exportPdf(Request $request, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        return $pdf->download('Laporan Akun', ['No', 'Dibuat', 'Username', 'Email', 'Role'], $this->exportAkunRows($request), 'akun-' . now()->format('Ymd-His'));
    }

    public function tambah(): RedirectResponse
    {
        return redirect()->route('admin.akun.index', [
            'open_form' => 1,
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $request->merge([
            'ruangan_id' => $this->resolveRuanganId($request),
        ]);

        $validated = $request->validate([
            'username' => ['required', 'string', 'max:255', 'unique:users,username'],
            'role' => ['required', 'string'],
            'ruangan_id' => ['nullable', 'integer', 'exists:ruangan,id'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah terdaftar.',
            'role.required' => 'Role wajib dipilih.',
            'role.in' => 'Role tidak valid.',
        ]);

        if (! SystemRoleRegistry::exists($validated['role'])) {
            return back()->withInput()->withErrors(['role' => 'Role tidak valid.']);
        }

        $isTeacher = $validated['role'] === 'teacher';
        $placeholderEmail = strtolower(trim($validated['username'])) . '@pending.local';

        $user = DB::transaction(function () use ($validated, $placeholderEmail, $isTeacher) {
            $user = User::create([
                'username' => $validated['username'],
                'email' => $placeholderEmail,
                'password' => Hash::make($validated['username']),
                'role' => $validated['role'],
                'ruangan_id' => null,
                'force_password_change' => $isTeacher,
                'email_verified_at' => $isTeacher ? null : now(),
            ]);

            $this->syncUserRuangan($user, $validated['ruangan_id'] ?? null);

            return $user->fresh();
        });

        AuditLog::create([
            'user_id' => $request->user()->id,
            'nama_tabel' => 'akun',
            'data_id' => $user->id,
            'nama_data' => $user->username,
            'aksi' => 'CREATE',
            'catatan' => 'Admin tambah akun baru. Role: ' . $user->role . '. Password awal: username. Email sementara: ' . $placeholderEmail,
        ]);

        return redirect()->route('admin.akun.index')->with('success', 'Akun berhasil ditambahkan.');
    }

    public function detail(int $id): View
    {
        $akun = User::query()
            ->with(['ruangan'])
            ->findOrFail($id);

        return view('pages.admin-akun-detail', [
            'judul' => 'Detail Akun',
            'akun' => $akun,
            'ruanganList' => Ruangan::query()->orderBy('nama_ruangan')->get(),
        ]);
    }

    public function updateRuangan(Request $request, int $id): RedirectResponse
    {
        $akun = User::query()->with(['ruangan'])->findOrFail($id);

        $request->merge([
            'ruangan_id' => $this->resolveRuanganId($request),
        ]);

        $validated = $request->validate([
            'ruangan_id' => ['nullable', 'integer', 'exists:ruangan,id'],
        ]);

        $ruanganLama = $akun->ruangan?->nama_ruangan ?? '-';
        $ruanganBaru = null;

        if (filled($validated['ruangan_id'] ?? null)) {
            $ruanganBaru = Ruangan::query()->find($validated['ruangan_id']);
        }

        if ((int) ($akun->ruangan_id ?? 0) === (int) ($validated['ruangan_id'] ?? 0)) {
            return redirect()->route('admin.akun.detail', $akun->id)->with('success', 'Ruangan akun tidak berubah.');
        }

        DB::transaction(function () use ($akun, $validated) {
            $this->syncUserRuangan($akun, $validated['ruangan_id'] ?? null);
        });

        AuditLog::create([
            'user_id' => $request->user()->id,
            'nama_tabel' => 'akun',
            'data_id' => $akun->id,
            'nama_data' => $akun->username,
            'aksi' => 'UPDATE',
            'jenis_kolom' => 'Ruangan Akun',
            'data_lama' => $ruanganLama,
            'data_baru' => $ruanganBaru?->nama_ruangan ?? '-',
            'catatan' => 'Admin mengubah ruangan akun.',
        ]);

        return redirect()->route('admin.akun.detail', $akun->id)->with('success', 'Ruangan akun berhasil diperbarui.');
    }

    public function reset(Request $request, int $id): RedirectResponse
    {
        $akun = User::query()->findOrFail($id);

        $dataLama = 'Username: ' . $akun->username . '; Email: ' . $akun->email . '; Google: ' . ($akun->google_id ? 'Terhubung' : 'Tidak');
        $emailReset = $akun->username . '@pending.local';

        $akun->update([
            'email' => $emailReset,
            'password' => Hash::make('password'),
            'google_id' => null,
            'remember_token' => null,
            'otp_code' => null,
            'otp_email' => null,
            'otp_expires_at' => null,
            'email_verified_at' => null,
            'force_password_change' => $akun->role === 'teacher',
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'nama_tabel' => 'akun',
            'data_id' => $akun->id,
            'nama_data' => $akun->username,
            'aksi' => 'RESET',
            'jenis_kolom' => 'Credential Akun',
            'data_lama' => $dataLama,
            'data_baru' => 'Password: password; Email: ' . $emailReset . '; Google: Tidak',
            'catatan' => 'Admin reset credential akun.',
        ]);

        return redirect()->route('admin.akun.detail', $akun->id)->with('success', 'Credential akun berhasil direset. Password baru: password. Email juga direset.');
    }

    public function hapus(Request $request, int $id): RedirectResponse
    {
        $akun = User::query()->findOrFail($id);

        if ($akun->id === $request->user()->id) {
            return back()->withErrors(['akun' => 'Admin tidak boleh menghapus akun sendiri.']);
        }

        if ($akun->role === 'admin' && User::query()->where('role', 'admin')->where('id', '!=', $akun->id)->count() === 0) {
            return back()->withErrors(['akun' => 'Minimal satu akun admin harus tetap ada.']);
        }

        AuditLog::create([
            'user_id' => $request->user()->id,
            'nama_tabel' => 'akun',
            'data_id' => $akun->id,
            'nama_data' => $akun->username,
            'aksi' => 'DELETE',
            'catatan' => 'Admin hapus akun. Role: ' . $akun->role,
        ]);

        $akun->delete();

        return redirect()->route('admin.akun.index')->with('success', 'Akun berhasil dihapus.');
    }

    public function logReset(Request $request): View
    {
        $data = $this->queryLog($request, 'RESET')->get();

        return view('pages.admin-log-reset', [
            'judul' => 'Log Reset',
            'data' => $data,
            'daftarAkun' => $this->daftarNamaAkunDariLog('RESET'),
            'daftarPelaku' => $this->daftarPelakuDariLog('RESET'),
        ]);
    }

    public function exportLogResetDocx(Request $request, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        return $docx->download('Laporan Log Reset Akun', ['No', 'Waktu', 'Akun', 'Pelaku'], $this->exportLogResetRows($request), 'log-reset-akun-' . now()->format('Ymd-His'));
    }

    public function exportLogResetPdf(Request $request, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        return $pdf->download('Laporan Log Reset Akun', ['No', 'Waktu', 'Akun', 'Pelaku'], $this->exportLogResetRows($request), 'log-reset-akun-' . now()->format('Ymd-His'));
    }

    public function logHapus(Request $request): View
    {
        $data = $this->queryLog($request, 'DELETE')->get()
            ->filter(function ($item) {
                return User::onlyTrashed()->whereKey($item->data_id)->exists();
            })
            ->values();

        return view('pages.admin-log-hapus', [
            'judul' => 'Log Hapus Akun',
            'data' => $data,
            'daftarAkun' => $data->pluck('nama_data')->filter()->unique()->values(),
            'daftarPelaku' => $data->map(fn ($item) => $item->user?->username)->filter()->unique()->sort()->values(),
        ]);
    }

    public function exportLogHapusDocx(Request $request, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        return $docx->download('Laporan Log Hapus Akun', ['No', 'Waktu', 'Akun', 'Pelaku'], $this->exportLogHapusRows($request), 'log-hapus-akun-' . now()->format('Ymd-His'));
    }

    public function exportLogHapusPdf(Request $request, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        return $pdf->download('Laporan Log Hapus Akun', ['No', 'Waktu', 'Akun', 'Pelaku'], $this->exportLogHapusRows($request), 'log-hapus-akun-' . now()->format('Ymd-His'));
    }

    public function pulihkan(Request $request, int $id): RedirectResponse
    {
        $akun = User::onlyTrashed()->findOrFail($id);

        if (User::query()->where('username', $akun->username)->where('id', '!=', $akun->id)->exists()) {
            return back()->withErrors(['akun' => 'Username akun sudah dipakai akun aktif lain.']);
        }

        if (User::query()->where('email', $akun->email)->where('id', '!=', $akun->id)->exists()) {
            return back()->withErrors(['akun' => 'Email akun sudah dipakai akun aktif lain.']);
        }

        $akun->restore();

        AuditLog::create([
            'user_id' => $request->user()->id,
            'nama_tabel' => 'akun',
            'data_id' => $akun->id,
            'nama_data' => $akun->username,
            'aksi' => 'RESTORE',
            'catatan' => 'Admin pulihkan akun. Role: ' . $akun->role,
        ]);

        return redirect()->route('admin.akun.log-hapus')->with('success', 'Akun berhasil dipulihkan.');
    }

    public function pulihkanSemua(Request $request): RedirectResponse
    {
        $jumlahDipulihkan = 0;
        $jumlahDilewati = 0;

        foreach (User::onlyTrashed()->get() as $akun) {
            if (User::query()->where('username', $akun->username)->where('id', '!=', $akun->id)->exists()) {
                $jumlahDilewati++;
                continue;
            }

            if (User::query()->where('email', $akun->email)->where('id', '!=', $akun->id)->exists()) {
                $jumlahDilewati++;
                continue;
            }

            $akun->restore();
            $jumlahDipulihkan++;

            AuditLog::create([
                'user_id' => $request->user()->id,
                'nama_tabel' => 'akun',
                'data_id' => $akun->id,
                'nama_data' => $akun->username,
                'aksi' => 'RESTORE',
                'catatan' => 'Admin pulihkan akun. Role: ' . $akun->role,
            ]);
        }

        if ($jumlahDipulihkan === 0 && $jumlahDilewati === 0) {
            return redirect()->route('admin.akun.log-hapus')->with('success', 'Tidak ada akun yang bisa dipulihkan.');
        }

        if ($jumlahDipulihkan > 0 && $jumlahDilewati > 0) {
            return redirect()->route('admin.akun.log-hapus')->with('success', 'Sebagian akun berhasil dipulihkan. ' . $jumlahDilewati . ' akun dilewati karena konflik username atau email.');
        }

        if ($jumlahDipulihkan > 0) {
            return redirect()->route('admin.akun.log-hapus')->with('success', 'Akun berhasil dipulihkan semua.');
        }

        return redirect()->route('admin.akun.log-hapus')->withErrors(['akun' => 'Tidak ada akun yang bisa dipulihkan karena konflik username atau email.']);
    }

    public function hapusPermanen(int $id): RedirectResponse
    {
        $akun = User::onlyTrashed()->findOrFail($id);

        AuditLog::query()
            ->where('nama_tabel', 'akun')
            ->where('data_id', $akun->id)
            ->where('aksi', 'DELETE')
            ->delete();

        $akun->forceDelete();

        return redirect()->route('admin.akun.log-hapus')->with('success', 'Akun berhasil dihapus permanen.');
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

    private function syncUserRuangan(User $user, ?int $ruanganId): void
    {
        $user->refresh();
        $ruanganId = $ruanganId ?: null;
        $ruanganLamaId = $user->ruangan_id;

        if ($ruanganLamaId && $ruanganLamaId !== $ruanganId) {
            Ruangan::query()
                ->where('id', $ruanganLamaId)
                ->where('pic_user_id', $user->id)
                ->update(['pic_user_id' => null]);
        }

        if ($ruanganId) {
            $ruanganBaru = Ruangan::query()->find($ruanganId);

            if ($ruanganBaru?->pic_user_id && $ruanganBaru->pic_user_id !== $user->id) {
                User::query()->where('id', $ruanganBaru->pic_user_id)->update(['ruangan_id' => null]);
            }

            Ruangan::query()
                ->where('pic_user_id', $user->id)
                ->where('id', '!=', $ruanganId)
                ->update(['pic_user_id' => null]);

            User::query()
                ->where('ruangan_id', $ruanganId)
                ->where('id', '!=', $user->id)
                ->update(['ruangan_id' => null]);

            $user->update(['ruangan_id' => $ruanganId]);
            $ruanganBaru?->update(['pic_user_id' => $user->id]);

            return;
        }

        $user->update(['ruangan_id' => null]);
        Ruangan::query()->where('pic_user_id', $user->id)->update(['pic_user_id' => null]);
    }

    private function exportAkunRows(Request $request): array
    {
        $roleDipilih = collect((array) $request->input('role', []))->filter()->values();

        return $this->filteredAkunQuery($request, $roleDipilih)->get()->map(function (User $akun, int $index) {
            return [
                $index + 1,
                optional($akun->created_at)->format('d/m/Y H:i'),
                $akun->username,
                str_ends_with((string) $akun->email, '@pending.local') ? '-' : $akun->email,
                $akun->roleLabel(),
            ];
        })->all();
    }

    private function exportLogResetRows(Request $request): array
    {
        return $this->queryLog($request, 'RESET')->get()->map(function (AuditLog $item, int $index) {
            return [
                $index + 1,
                optional($item->created_at)->format('d/m/Y H:i'),
                $item->nama_data,
                $item->user?->username ?? '-',
            ];
        })->all();
    }

    private function exportLogHapusRows(Request $request): array
    {
        return $this->queryLog($request, 'DELETE')->get()
            ->filter(fn ($item) => User::onlyTrashed()->whereKey($item->data_id)->exists())
            ->values()
            ->map(function (AuditLog $item, int $index) {
                return [
                    $index + 1,
                    optional($item->created_at)->format('d/m/Y H:i'),
                    $item->nama_data,
                    $item->user?->username ?? '-',
                ];
            })->all();
    }

    private function filteredAkunQuery(Request $request, \Illuminate\Support\Collection $roleDipilih)
    {
        $query = User::query();

        if ($request->filled('username')) {
            $username = $request->input('username');
            $query->where('username', 'like', '%' . $username . '%');
        }

        if ($request->filled('email')) {
            $email = $request->input('email');
            $query->where('email', 'like', '%' . $email . '%');
        }

        if ($roleDipilih->isNotEmpty()) {
            $query->whereIn('role', $roleDipilih->all());
        }

        if ($request->filled('mulai')) {
            $query->whereDate('created_at', '>=', $request->input('mulai'));
        }

        if ($request->filled('selesai')) {
            $query->whereDate('created_at', '<=', $request->input('selesai'));
        }

        return $query->orderByDesc('created_at')->orderByDesc('id');
    }

    private function queryLog(Request $request, string $aksi)
    {
        $query = AuditLog::query()
            ->where('nama_tabel', 'akun')
            ->where('aksi', $aksi)
            ->with('user')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($request->filled('cari')) {
            $query->where('nama_data', 'like', '%' . $request->input('cari') . '%');
        }

        if ($request->filled('pelaku')) {
            $pelaku = $request->input('pelaku');
            $query->whereHas('user', function ($userQuery) use ($pelaku) {
                $userQuery->where('username', 'like', '%' . $pelaku . '%');
            });
        }

        if ($request->filled('mulai')) {
            $query->whereDate('created_at', '>=', $request->input('mulai'));
        }

        if ($request->filled('selesai')) {
            $query->whereDate('created_at', '<=', $request->input('selesai'));
        }

        return $query;
    }

    private function daftarNamaAkunDariLog(string $aksi)
    {
        return AuditLog::query()
            ->where('nama_tabel', 'akun')
            ->where('aksi', $aksi)
            ->orderBy('nama_data')
            ->pluck('nama_data')
            ->filter()
            ->unique()
            ->values();
    }

    private function daftarPelakuDariLog(string $aksi)
    {
        return AuditLog::query()
            ->where('nama_tabel', 'akun')
            ->where('aksi', $aksi)
            ->with('user:id,username')
            ->get()
            ->map(fn (AuditLog $log) => $log->user?->username)
            ->filter()
            ->unique()
            ->sort()
            ->values();
    }
}
