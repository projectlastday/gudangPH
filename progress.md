# Code Context

## Files Retrieved
1. `Gudang_PH/app/Models/Barang.php` (lines 11-57) - Global inventory model; stock is stored directly on `barang` as `stok_baik`, `stok_kurang_baik`, `stok_rusak`.
2. `Gudang_PH/app/Models/BarangMasuk.php` (lines 11-33) - Incoming transaction header with `tanggal_masuk`, `sumber_toko`, `dana_keluar`, `catatan`, `gambar_paths`.
3. `Gudang_PH/app/Models/DetailBarangMasuk.php` (lines 11-39) - Incoming transaction lines linked to `barang_masuk` and `barang`.
4. `Gudang_PH/app/Models/Penarikan.php` (lines 11-61) - Outgoing/request transaction header with approval fields `status`, `requested_by`, `reviewed_by`, `reviewed_at`, `rejection_reason`.
5. `Gudang_PH/app/Models/DetailPenarikan.php` (lines 11-39) - Outgoing transaction lines linked to `penarikan` and `barang`.
6. `Gudang_PH/app/Models/User.php` (lines 13-109) - Auth/account model; role-based behavior and penarikan requester/reviewer relations.
7. `Gudang_PH/app/Models/AuditLog.php` (lines 8-23) - Generic audit log for create/update/delete/reset/restore.
8. `Gudang_PH/app/Models/Role.php` (lines 5-17) - Dynamic role catalog.
9. `Gudang_PH/app/Models/RolePermission.php` (lines 5-17) - Per-role permission overrides.
10. `Gudang_PH/app/Support/SystemPermissionRegistry.php` (lines 12-218) - Permission keys/defaults; currently no ruangan/PIC/transfer permissions.
11. `Gudang_PH/app/Support/SystemSettings.php` (lines 17-131) - Role permission resolution and feature flag cache.
12. `Gudang_PH/app/Support/LogEditHelper.php` (lines 7-43) - Shared audit writer used by stock modules.
13. `Gudang_PH/app/Http/Controllers/BarangController.php` (lines 13-210) - Barang CRUD; item identity is only category + name + created_at.
14. `Gudang_PH/app/Http/Controllers/BarangMasukController.php` (lines 21-196, 199-420) - Barang masuk flow; writes header + detail then increments stock on `barang`.
15. `Gudang_PH/app/Http/Controllers/PenarikanController.php` (lines 21-159, 209-520) - Barang keluar/request flow; teacher creates pending requests, manager/admin may create approved transactions directly.
16. `Gudang_PH/app/Http/Controllers/AdminAkunController.php` (lines 19-255) - Account CRUD/reset/restore; no PIC/room ownership fields on user.
17. `Gudang_PH/app/Http/Controllers/LogHapusController.php` (lines 57-104, 184-251, 297-425) - Restore/permanent-delete logic for soft-deleted stock transactions.
18. `Gudang_PH/app/Http/Controllers/AdminWebsiteSettingsController.php` (lines 24-237) - Role/permission management UI backend.
19. `Gudang_PH/routes/web.php` (lines 50-156) - All authenticated module routes and middleware.
20. `Gudang_PH/database/migrations/2026_04_14_000200_create_barang_table.php` (lines 11-22) - `barang` schema.
21. `Gudang_PH/database/migrations/2026_04_14_000300_create_barang_masuk_table.php` (lines 11-20) - `barang_masuk` schema.
22. `Gudang_PH/database/migrations/2026_04_14_000400_create_detail_barang_masuk_table.php` (lines 11-21) - `detail_barang_masuk` schema.
23. `Gudang_PH/database/migrations/2026_04_14_000500_create_penarikan_table.php` (lines 11-18) - Base `penarikan` schema.
24. `Gudang_PH/database/migrations/2026_04_14_000600_create_detail_penarikan_table.php` (lines 11-21) - `detail_penarikan` schema.
25. `Gudang_PH/database/migrations/2026_04_25_000200_add_request_fields_to_penarikan_table.php` (lines 12-31) - Approval/request metadata on `penarikan`.
26. `Gudang_PH/database/migrations/0001_01_01_000000_create_users_table.php` (lines 14-37) - Base users/auth tables.
27. `Gudang_PH/database/migrations/2026_04_25_000100_add_role_to_users_table.php` (lines 12-22) - Adds `role` to users.
28. `Gudang_PH/database/migrations/2026_04_25_000400_add_auth_fields_to_users_table.php` (lines 13-49) - Adds `username`, `google_id`, OTP fields.
29. `Gudang_PH/database/migrations/2026_04_26_000100_add_phone_whatsapp_to_users_table.php` (lines 11-19) - Adds `phone_whatsapp`.
30. `Gudang_PH/database/migrations/2026_04_28_000100_add_deleted_at_to_users_table.php` (lines 11-19) - Soft delete support on users.
31. `Gudang_PH/database/migrations/2026_04_28_000200_drop_name_from_users_table.php` (lines 11-19) - Final users shape removes `name`.
32. `Gudang_PH/database/migrations/2026_04_14_000800_create_audit_log_table.php` (lines 11-23) - Audit table schema.
33. `Gudang_PH/database/migrations/2026_05_01_160000_expand_website_settings_and_create_role_permissions_table.php` (lines 12-35) - Feature flags + `role_permissions`.
34. `Gudang_PH/database/migrations/2026_05_01_180000_create_roles_table.php` (lines 12-24) - Dynamic roles table.
35. `Gudang_PH/resources/views/pages/partials/barang-form.blade.php` (lines 9-77) - Barang form fields.
36. `Gudang_PH/resources/views/pages/partials/barang-masuk-form.blade.php` (lines 7-169, 177-260) - Incoming stock form; item lines only pick barang + condition quantities.
37. `Gudang_PH/resources/views/pages/partials/barang-masuk-edit-form.blade.php` (lines 7-227, 229-320) - Incoming edit/delete UX with optional stock rollback.
38. `Gudang_PH/resources/views/pages/partials/penarikan-form.blade.php` (lines 8-138, 141-229) - Outgoing/request form; no destination room/PIC fields.
39. `Gudang_PH/resources/views/pages/partials/penarikan-detail-form.blade.php` (lines 12-270, 273-320) - Outgoing detail/edit/review/delete UX.
40. `Gudang_PH/resources/views/pages/partials/admin-akun-form.blade.php` (lines 19-63) - Account creation fields; no PIC ownership linkage.

## Key Code
```php
// app/Models/Barang.php
protected $fillable = [
    'kategori_id',
    'nama_barang',
    'created_at',
    'stok_baik',
    'stok_kurang_baik',
    'stok_rusak',
    'stok_minimum_baik',
];
```

```php
// app/Http/Controllers/BarangMasukController.php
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
```

```php
// app/Http/Controllers/PenarikanController.php
if ($user->isTeacher()) {
    $penarikan = Penarikan::create([
        'tanggal_penarikan' => Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal_penarikan'], config('app.timezone')),
        'ulasan' => trim($validated['ulasan']),
        'status' => 'pending',
        'requested_by' => $user->id,
    ]);
    $this->simpanDetail($penarikan, $items);
} else {
    $penarikan = Penarikan::create([
        'tanggal_penarikan' => Carbon::createFromFormat('Y-m-d H:i', $validated['tanggal_penarikan'], config('app.timezone')),
        'ulasan' => trim($validated['ulasan']),
        'status' => 'approved',
        'requested_by' => $user->id,
        'reviewed_by' => $user->id,
        'reviewed_at' => now(),
    ]);
    $this->simpanDetailDanKurangiStok($penarikan, $items);
}
```

```php
// app/Http/Controllers/PenarikanController.php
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
```

```php
// app/Support/SystemPermissionRegistry.php
"barang.view" => [...],
"barang.manage" => [...],
"barang_masuk.view" => [...],
"barang_masuk.manage" => [...],
"barang_keluar.view" => [...],
"barang_keluar.manage" => [...],
"permintaan_keluar.view" => [...],
"permintaan_keluar.review" => [...],
```

```php
// resources/views/pages/partials/penarikan-form.blade.php
<input ... name="items[{{ $index }}][barang_nama]" ...>
<input type="hidden" name="items[{{ $index }}][barang_id]" ...>
<input type="number" name="items[{{ $index }}][qty_baik]" ...>
<input type="number" name="items[{{ $index }}][qty_kurang_baik]" ...>
<input type="number" name="items[{{ $index }}][qty_rusak]" ...>
```

## Architecture
- Current stock model is **global per barang row**. There is no room, owner, or location dimension anywhere in `barang`, `detail_barang_masuk`, or `detail_penarikan`.
- `barang_masuk` is a header-detail transaction. Its details reference `barang`, and controller logic immediately increments aggregate stock fields on `barang`.
- `penarikan` doubles as **barang keluar + approval workflow**. Teachers create pending requests; manager/admin either approve later or create approved outgoing transactions immediately. Approved flows decrement aggregate stock on `barang`.
- `users` only model identity/auth/role. There is no existing PIC ownership relation to barang or room.
- Permissions are dynamic-capable (`roles`, `role_permissions`, `SystemSettings`) but the registry only defines existing modules. New module/menu visibility requires new keys in `SystemPermissionRegistry` plus settings UI automatically follows the registry.
- Logs are generic via `audit_log` + `LogEditHelper`. `LogHapusController` contains special-case restore logic only for `kategori`, `barang`, `barang_masuk`, and `penarikan`; new room-transfer/location-aware tables would need matching restore rules if soft-deleted.

### Current Table Relationships
- `kategori (1) -> (n) barang` via `barang.kategori_id`.
- `barang (1) -> (n) detail_barang_masuk` via `detail_barang_masuk.barang_id`.
- `barang_masuk (1) -> (n) detail_barang_masuk` via `detail_barang_masuk.barang_masuk_id`.
- `barang (1) -> (n) detail_penarikan` via `detail_penarikan.barang_id`.
- `penarikan (1) -> (n) detail_penarikan` via `detail_penarikan.penarikan_id`.
- `users (1) -> (n) penarikan.requested_by`.
- `users (1) -> (n) penarikan.reviewed_by`.
- `users (1) -> (n) audit_log.user_id`.
- `roles` is not FK-linked; `users.role` and `role_permissions.role` are string slugs, not constrained foreign keys.

### What is missing for Ruangan + PIC ownership + room transfer
- No `ruangan` table/model/controller/routes/views.
- No `room_id`, `pic_user_id`, or ownership fields on `barang`.
- No per-room stock ledger/table; because stock lives only on `barang`, one item cannot be split across rooms/PICs cleanly.
- No transaction type for internal transfer between rooms/PICs.
- No permissions for room module or transfer workflow.
- No account fields for default room/PIC assignment.

### Concrete existing files likely touched
**Must change**
- `app/Models/Barang.php`
- `app/Models/User.php`
- `app/Http/Controllers/BarangController.php`
- `app/Http/Controllers/BarangMasukController.php`
- `app/Http/Controllers/PenarikanController.php`
- `app/Http/Controllers/LogHapusController.php`
- `app/Support/SystemPermissionRegistry.php`
- `app/Support/SystemSettings.php` (cache will work, but new keys depend on registry)
- `app/Http/Controllers/AdminWebsiteSettingsController.php` (mostly indirect via registry; role creation remains fine)
- `routes/web.php`
- `resources/views/pages/partials/barang-form.blade.php`
- `resources/views/pages/partials/barang-masuk-form.blade.php`
- `resources/views/pages/partials/barang-masuk-edit-form.blade.php`
- `resources/views/pages/partials/penarikan-form.blade.php`
- `resources/views/pages/partials/penarikan-detail-form.blade.php`
- `resources/views/pages/partials/admin-akun-form.blade.php`

**Likely new files**
- `app/Models/Ruangan.php`
- `app/Models/MutasiRuangan.php` or `TransferRuangan.php`
- `app/Models/DetailMutasiRuangan.php`
- `app/Http/Controllers/RuanganController.php`
- `app/Http/Controllers/TransferRuanganController.php`
- Room/transfer Blade pages
- New migrations for `ruangan`, room assignment / ledger / transfer tables

## Migration Strategy
### Recommended approach: keep current global barang master, add room-level stock tables
Safest with least breakage:
1. **Create `ruangan` table**
   - `id`, `nama_ruangan`, optional `kode`, optional `deskripsi`, timestamps, soft deletes.
2. **Create room stock ownership table instead of overloading `barang`**
   - e.g. `barang_ruangan` or `inventaris_ruangan`
   - columns: `id`, `barang_id`, `ruangan_id`, `pic_user_id` nullable, `stok_baik`, `stok_kurang_baik`, `stok_rusak`, timestamps, soft deletes
   - unique key on (`barang_id`, `ruangan_id`, `pic_user_id`) or better separate ownership model depending on rules.
3. **Backfill**
   - Create one default room like `Gudang Utama`.
   - Move current `barang.stok_*` totals into `barang_ruangan` rows for that default room.
   - Keep `barang.stok_*` temporarily as aggregate/cache for compatibility, or stop using them after controller refactor.
4. **Extend incoming stock flow**
   - `barang_masuk` header likely needs destination room/PIC fields, or `detail_barang_masuk` needs `ruangan_id` + `pic_user_id` per line if one purchase can be split.
5. **Keep `penarikan` for external outgoing/requests**
   - Add source room/PIC per detail or per header; approved requests should decrement room-level stock, not global `barang` stock.
6. **Create internal transfer table**
   - e.g. `transfer_ruangan` header: `tanggal_transfer`, `asal_ruangan_id`, `tujuan_ruangan_id`, `requested_by`, `approved_by`, `status`, `catatan`.
   - detail table for item quantities by condition.
   - If PIC can change without room change, either add `asal_pic_user_id` / `tujuan_pic_user_id`, or make source/target ownership each explicit.
7. **Add permissions**
   - Suggested keys: `ruangan.view`, `ruangan.manage`, `transfer_ruangan.view`, `transfer_ruangan.manage`, maybe `transfer_ruangan.review`.
8. **Add restore/log handling**
   - New `nama_tabel` cases in logs and restore logic if transfers/room-stock rows are soft deleted.

### Alternative approach: add `ruangan_id` and `pic_user_id` directly to `barang`
Not recommended if one barang can exist in multiple rooms or under multiple PICs, because the current schema treats `barang` as the item master and stock container simultaneously. Adding one room/user FK to `barang` would force each room-owned stock into separate barang rows and duplicate the catalog.

## Start Here
1. `app/Http/Controllers/BarangMasukController.php` - this is where stock is added today; it reveals the core assumption that stock is global on `barang`.
2. `app/Http/Controllers/PenarikanController.php` - this is where stock leaves and where approval/request behavior already exists, useful for room transfer workflow design.
3. `app/Models/Barang.php` + `database/migrations/2026_04_14_000200_create_barang_table.php` - confirms the current single-row-per-item stock model that must be normalized for rooms/PIC ownership.
4. `app/Support/SystemPermissionRegistry.php` + `routes/web.php` - add module visibility and new routes after data model decisions are made.
