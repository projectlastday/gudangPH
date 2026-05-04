<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Support\SystemRoleRegistry;
use App\Services\DocxTableExportService;
use App\Services\PdfTableExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        ]);
    }

    public function exportDocx(Request $request, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        return $docx->download('Laporan Akun', ['No', 'Dibuat', 'Username', 'Email', 'Role'], $this->exportAkunRows($request), 'akun-' . now()->format('Ymd-His'));
    }

    public function exportPdf(Request $request, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\BinaryFileResponse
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
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:255', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah terdaftar.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'role.required' => 'Role wajib dipilih.',
            'role.in' => 'Role tidak valid.',
        ]);

        if (! SystemRoleRegistry::exists($validated['role'])) {
            return back()->withInput()->withErrors(['role' => 'Role tidak valid.']);
        }

        $isTeacher = $validated['role'] === 'teacher';

        $user = User::create([
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => Hash::make(Str::random(40)),
            'role' => $validated['role'],
            'force_password_change' => $isTeacher,
            'email_verified_at' => $isTeacher ? null : now(),
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'nama_tabel' => 'akun',
            'data_id' => $user->id,
            'nama_data' => $user->username,
            'aksi' => 'CREATE',
            'catatan' => 'Admin tambah akun baru. Role: ' . $user->role,
        ]);

        return redirect()->route('admin.akun.index')->with('success', 'Akun berhasil ditambahkan.');
    }

    public function detail(int $id): View
    {
        $akun = User::query()->findOrFail($id);

        return view('pages.admin-akun-detail', [
            'judul' => 'Detail Akun',
            'akun' => $akun,
        ]);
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

    public function exportLogResetDocx(Request $request, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        return $docx->download('Laporan Log Reset Akun', ['No', 'Waktu', 'Akun', 'Pelaku'], $this->exportLogResetRows($request), 'log-reset-akun-' . now()->format('Ymd-His'));
    }

    public function exportLogResetPdf(Request $request, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\BinaryFileResponse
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

    public function exportLogHapusDocx(Request $request, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        return $docx->download('Laporan Log Hapus Akun', ['No', 'Waktu', 'Akun', 'Pelaku'], $this->exportLogHapusRows($request), 'log-hapus-akun-' . now()->format('Ymd-His'));
    }

    public function exportLogHapusPdf(Request $request, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\BinaryFileResponse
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
