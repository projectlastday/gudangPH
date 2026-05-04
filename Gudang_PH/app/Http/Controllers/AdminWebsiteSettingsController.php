<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\User;
use App\Models\WebsiteSetting;
use App\Services\DocxTableExportService;
use App\Services\PdfTableExportService;
use App\Support\SystemPermissionRegistry;
use App\Support\SystemRoleRegistry;
use App\Support\SystemSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminWebsiteSettingsController extends Controller
{
    private const DEFAULT_LOGO = 'images/logo-ph.png';

    public function index(): View
    {
        $setting = WebsiteSetting::query()->firstOrCreate(['id' => 1], [
            'system_name' => 'Gudang PH',
            'school_name' => 'Sekolah Permata Harapan',
            'ai_chat_enabled' => true,
            'google_login_enabled' => true,
            'otp_login_enabled' => true,
            'pdf_export_enabled' => true,
        ]);

        $permissions = SystemPermissionRegistry::permissions();
        $roles = SystemPermissionRegistry::roleLabels();
        $permissionMatrix = [];

        foreach (array_keys($roles) as $role) {
            $permissionMatrix[$role] = SystemSettings::permissionsForRole($role);
        }

        return view('pages.admin-website-settings', [
            'judul' => 'Pengaturan Sistem',
            'setting' => $setting,
            'logoUrl' => asset($setting->logo_path ?: self::DEFAULT_LOGO),
            'roles' => $roles,
            'permissions' => $permissions,
            'permissionMatrix' => $permissionMatrix,
            'roleList' => Role::query()
                ->orderByRaw("CASE WHEN slug = 'admin' THEN 0 ELSE 1 END")
                ->orderByDesc('is_system')
                ->orderBy('name')
                ->get()
                ->map(function (Role $role) {
                    $role->akun_count = User::query()->where('role', $role->slug)->count();

                    return $role;
                }),
        ]);
    }

    public function exportDocx(Request $request, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        return $docx->download('Matriks Hak Akses', $this->exportHeaders(), $this->exportRows(), 'matriks-hak-akses-' . now()->format('Ymd-His'));
    }

    public function exportPdf(Request $request, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        return $pdf->download('Matriks Hak Akses', $this->exportHeaders(), $this->exportRows(), 'matriks-hak-akses-' . now()->format('Ymd-His'));
    }

    private function exportHeaders(): array
    {
        $roles = SystemPermissionRegistry::roleLabels();
        return array_merge(['Hak Akses'], array_values($roles));
    }

    private function exportRows(): array
    {
        $permissions = SystemPermissionRegistry::permissions();
        $roles = SystemPermissionRegistry::roleLabels();
        $rows = [];

        foreach ($permissions as $key => $permission) {
            $row = [$permission['label']];
            foreach (array_keys($roles) as $role) {
                $matrix = SystemSettings::permissionsForRole($role);
                $row[] = ($matrix[$key] ?? false) ? 'V' : '-';
            }
            $rows[] = $row;
        }

        return $rows;
    }

    public function updateLogo(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'logo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'logo.required' => 'Logo wajib dipilih.',
            'logo.image' => 'File logo harus berupa gambar.',
            'logo.mimes' => 'Logo harus berformat JPG, JPEG, PNG, atau WebP.',
            'logo.max' => 'Ukuran logo maksimal 2 MB.',
        ]);

        $setting = WebsiteSetting::query()->firstOrCreate(['id' => 1]);
        $oldLogoPath = $setting->logo_path;
        $directory = public_path('uploads/settings');

        File::ensureDirectoryExists($directory);

        $file = $validated['logo'];
        $filename = 'website-logo-' . Str::random(16) . '.' . $file->getClientOriginalExtension();
        $file->move($directory, $filename);

        $newLogoPath = 'uploads/settings/' . $filename;

        $setting->update([
            'logo_path' => $newLogoPath,
        ]);

        if ($oldLogoPath && $oldLogoPath !== self::DEFAULT_LOGO) {
            $oldAbsolutePath = public_path($oldLogoPath);
            if (is_file($oldAbsolutePath)) {
                @unlink($oldAbsolutePath);
            }
        }

        SystemSettings::flush();

        return redirect()->route('admin.website-settings')->with('success', 'Logo sistem berhasil diperbarui.');
    }

    public function updateIdentity(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'system_name' => ['required', 'string', 'max:120'],
            'school_name' => ['required', 'string', 'max:150'],
        ], [
            'system_name.required' => 'Nama sistem wajib diisi.',
            'school_name.required' => 'Nama sekolah / unit wajib diisi.',
        ]);

        WebsiteSetting::query()->firstOrCreate(['id' => 1])->update([
            'system_name' => trim($validated['system_name']),
            'school_name' => trim($validated['school_name']),
        ]);

        SystemSettings::flush();

        return redirect()->route('admin.website-settings')->with('success', 'Identitas sistem berhasil disimpan.');
    }

    public function updateFeatures(Request $request): RedirectResponse
    {
        WebsiteSetting::query()->firstOrCreate(['id' => 1])->update([
            'ai_chat_enabled' => $request->boolean('ai_chat_enabled'),
            'google_login_enabled' => $request->boolean('google_login_enabled'),
            'otp_login_enabled' => $request->boolean('otp_login_enabled'),
            'pdf_export_enabled' => $request->boolean('pdf_export_enabled'),
        ]);

        SystemSettings::flush();

        return redirect()->route('admin.website-settings')->with('success', 'Fitur sistem berhasil diperbarui.');
    }

    public function updatePermissions(Request $request): RedirectResponse
    {
        $submitted = $request->input('permissions', []);
        $roles = array_keys(SystemPermissionRegistry::roleLabels());
        $permissionKeys = array_keys(SystemPermissionRegistry::permissions());

        DB::transaction(function () use ($submitted, $roles, $permissionKeys) {
            foreach ($roles as $role) {
                foreach ($permissionKeys as $permission) {
                    $allowed = in_array($permission, $submitted[$role] ?? [], true);

                    if ($role === 'admin' || SystemPermissionRegistry::isLocked($role, $permission)) {
                        $allowed = true;
                    }

                    RolePermission::query()->updateOrCreate(
                        ['role' => $role, 'permission' => $permission],
                        ['allowed' => $allowed],
                    );
                }
            }
        });

        SystemSettings::flush();

        return redirect()->route('admin.website-settings')->with('success', 'Hak akses role berhasil diperbarui.');
    }

    public function createRole(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ], [
            'name.required' => 'Nama role wajib diisi.',
        ]);

        $namaRole = trim($validated['name']);
        $slugDasar = Str::slug($namaRole, '-');
        $slugDasar = $slugDasar !== '' ? $slugDasar : 'role-baru';
        $slug = $slugDasar;
        $counter = 2;

        while (Role::query()->where('slug', $slug)->exists()) {
            $slug = $slugDasar . '-' . $counter;
            $counter++;
        }

        $role = Role::query()->create([
            'name' => $namaRole,
            'slug' => $slug,
            'is_system' => false,
        ]);

        foreach (array_keys(SystemPermissionRegistry::permissions()) as $permission) {
            RolePermission::query()->updateOrCreate(
                ['role' => $role->slug, 'permission' => $permission],
                ['allowed' => false],
            );
        }

        SystemSettings::flush();

        return redirect()->route('admin.website-settings')->with('success', 'Role baru berhasil ditambahkan.');
    }

    public function deleteRole(int $id): RedirectResponse
    {
        $role = Role::query()->findOrFail($id);

        if ($role->slug === 'admin') {
            return back()->withErrors(['role' => 'Role admin tidak boleh dihapus.']);
        }

        $penggunaRole = User::query()->where('role', $role->slug)->get();

        foreach ($penggunaRole as $akun) {
            AuditLog::create([
                'user_id' => request()->user()->id,
                'nama_tabel' => 'akun',
                'data_id' => $akun->id,
                'nama_data' => $akun->username,
                'aksi' => 'DELETE',
                'catatan' => 'Akun dihapus karena role ' . $role->name . ' dihapus.',
            ]);

            $akun->delete();
        }

        RolePermission::query()->where('role', $role->slug)->delete();
        $role->delete();

        SystemSettings::flush();

        $jumlahAkun = $penggunaRole->count();
        $pesan = 'Role berhasil dihapus.';

        if ($jumlahAkun > 0) {
            $pesan .= ' ' . $jumlahAkun . ' akun yang memakai role ini juga dihapus.';
        }

        return redirect()->route('admin.website-settings')->with('success', $pesan);
    }
}
