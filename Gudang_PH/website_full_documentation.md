# Website Full Documentation: Sistem Inventaris Gudang PH

## 1. Introduction
Sistem Inventaris Gudang PH adalah aplikasi manajemen aset internal sekolah yang dirancang untuk mengotomatisasi pencatatan, pelacakan, dan audit barang. Sistem ini dibangun dengan Laravel untuk memberikan platform yang aman dan terstruktur bagi sekolah dalam mengelola siklus hidup barang—mulai dari pembelian (Barang Masuk), distribusi ke unit (Barang Keluar), pemindahan antar ruangan (Pindah Barang), hingga pemantauan kondisi fisik (Stok Opname).

Tujuan utama sistem ini adalah:
- Menyediakan transparansi stok barang secara real-time.
- Meminimalisir risiko kehilangan aset melalui jejak audit yang ketat.
- Mempermudah pelaporan bagi pihak manajemen sekolah.

Sistem ini mendukung tiga peran utama: **Guru (Teacher)** sebagai pemohon, **Manager** sebagai pengelola operasional, dan **Admin** sebagai pengendali otoritas tertinggi.

---

## 2. System Overview

### 2.1 Navigation Structure
Navigasi utama berada pada sidebar sisi kiri yang dikelompokkan secara logis:
- **UTAMA:** Akses cepat ke Dashboard.
- **INVENTARIS:** Modul operasional barang (Kategori, Barang, Masuk, Keluar, Opname, Ruangan, Pindah).
- **LAPORAN:** Audit trail sistem (Log Tambah, Edit, Hapus).
- **ADMIN:** Manajemen pengguna dan sistem (khusus Admin).

### 2.2 Module Grouping
1.  **Core Inventory:** Manajemen data master barang dan kategori.
2.  **Transactions:** Alur masuk, keluar, dan mutasi barang dengan sistem persetujuan (approval).
3.  **Governance:** Manajemen ruangan dan penanggung jawab (PIC).
4.  **Audit:** Pencatatan setiap aktivitas perubahan data untuk akuntabilitas.
5.  **Administration:** Pengelolaan akun pengguna, hak akses, dan konfigurasi global.

---

## 3. Page-by-Page Documentation

### 3.1 Login / Authentication
- **Route:** `/login`
- **Main Purpose:** Memastikan hanya personel sekolah terdaftar yang dapat mengakses data inventaris.
- **Main Layout:** Header dengan logo, form input di tengah, dan area integrasi login pihak ketiga di bawah button login utama.
- **Features:**
    - **Standard Login:** Username dan password dengan validasi Laravel.
    - **OTP Login:** Mengirimkan kode 6 digit ke email. Berguna jika pengguna lupa password tetapi memiliki akses email sekolah.
    - **Google Login:** Integrasi OAuth 2.0 untuk kemudahan akses menggunakan akun Google Workspace sekolah.
- **User Flow:** User membuka halaman -> Pilih metode login -> Masukkan kredensial -> Diarahkan ke modul sesuai peran.
- **Role Access:** Semua peran (Guest).
- **Restrictions:** Redirect otomatis ke halaman index jika sudah login.

### 3.2 Dashboard (Dasbor)
- **Route:** `/dasbor`
- **Main Purpose:** Pusat komando dan informasi statistik bagi pengambil keputusan.
- **Main Layout:** 
    - **Stat Cards:** 6 kartu statistik di bagian atas (Total Kategori, Barang, Masuk, Keluar, Opname, Pending).
    - **Tables:** Stok Terdikit (kiri), Aktivitas Terakhir (tengah), Log Terakhir (kanan).
    - **Notification Area:** Permintaan Masuk yang menunggu review.
    - **Chart Area:** Grafik batang dana pembelian per periode.
- **Filters:** Dropdown Tahun dan Tampilan (Tahunan/Bulanan) pada grafik dana.
- **Data Displayed:** Angka agregat stok, list barang kritis, nama user yang baru saja beraktivitas, dan jumlah rupiah pengeluaran.
- **Role Access:** Admin (Ya), Manager (Ya), Guru (Tidak - Redirect ke Barang Keluar).
- **Notes:** Tombol "AI Chat" tersedia di pojok kanan atas untuk bantuan asisten inventaris berbasis teks.

### 3.3 Kategori
- **Route:** `/kategori`
- **Main Purpose:** Klasifikasi barang secara sistematis.
- **Main Layout:** Header dengan judul dan tombol ekspor, panel filter di atas tabel, dan tabel data kategori di bawah.
- **Filters:** Cari Nama (textbox), range Stok (number), range Tanggal dibuat (date), dan Sorting (Terbaru, Nama, Jumlah).
- **Main Actions:**
    - **Tambah Kategori:** Muncul sebagai inline form (Manager/Admin).
    - **Detail:** Menampilkan statistik detail dan daftar barang per kategori tersebut.
    - **Export:** Unduh format DOCX/PDF yang menghormati filter aktif.
- **Role Capabilities:**
    - **Guru:** Hanya melihat daftar dan ekspor.
    - **Manager/Admin:** CRUD (Create, Read, Update, Delete) kategori.
- **Notes:** Kategori tidak dapat dihapus jika masih terdapat barang aktif di dalamnya (proteksi integritas data).

### 3.4 Barang
- **Route:** `/barang`
- **Main Purpose:** Katalog lengkap seluruh aset sekolah.
- **Data Displayed:** Foto barang, Nama, Kategori (Badge), dan grid stok (Baik, Kurang Baik, Rusak).
- **Filters:** Pencarian Autocomplete Nama, Filter Kategori, range Stok, range Tanggal, dan Sorting stok spesifik (misal: Urutkan berdasarkan stok Rusak).
- **Main Actions:**
    - **Tambah Barang:** Form lengkap untuk nama, kategori, deskripsi, dan foto.
    - **Detail:** Riwayat lengkap mutasi barang tersebut dari pertama masuk hingga saat ini.
    - **Edit:** Mengubah metadata barang.
    - **Hapus:** Soft delete data barang.
- **Step-by-Step Flow:** Cari barang -> Lihat detail stok -> (Optional) Export riwayat untuk audit fisik.
- **Role Access:** Semua (Ya). Guru tidak bisa melakukan aksi tulis (Tambah/Edit/Hapus).

### 3.5 Barang Masuk
- **Route:** `/barang-masuk`
- **Main Purpose:** Dokumentasi penambahan stok baru ke gudang.
- **Main Layout:** Tabel riwayat dengan status badges (Pending, Approved, Rejected).
- **Filters:** Cari Sumber/Toko, Filter Kategori barang di dalamnya, Status transaksi, range Dana, dan range Tanggal.
- **Main Actions:**
    - **Tambah:** Form dinamis untuk memasukkan item dalam jumlah banyak (Multiple Items).
    - **Review:** Halaman khusus bagi Manager/Admin untuk menyetujui data sebelum stok benar-benar masuk.
- **User Flow:** Manager mencatat pembelian -> Admin/Manager lain memverifikasi -> Stok Barang otomatis terupdate di modul Barang.
- **Restrictions:** Guru hanya bisa melihat riwayat masuk, tidak bisa membuat atau meninjau transaksi.

### 3.6 Barang Keluar (Penarikan)
- **Route:** `/barang-keluar`
- **Main Purpose:** Dokumentasi pengambilan barang untuk operasional sekolah.
- **UI Structure:** Serupa dengan Barang Masuk, namun menyertakan informasi "Ruangan Tujuan" dan "Pengaju".
- **Main Actions:**
    - **Ajukan:** Form permintaan bagi Guru/Manager.
    - **Setujui/Tolak:** Tombol aksi pada detail transaksi.
- **Step-by-Step Flow (Guru):** Buka halaman -> Klik Ajukan -> Pilih barang & jumlah -> Pilih ruangan tujuan -> Simpan.
- **Role Access:** Semua (Ya).
- **Notes:** Stok barang berkurang seketika setelah status berubah menjadi "Disetujui".

### 3.7 Stok Opname
- **Route:** `/stok-opname`
- **Main Purpose:** Sinkronisasi data sistem dengan kondisi fisik barang yang mungkin berubah (rusak/hilang).
- **Main Layout:** Tabel riwayat audit.
- **Aksi Khusus:** Form penyesuaian yang membandingkan "Kondisi Dari" ke "Kondisi Ke".
- **User Flow:** Petugas membawa daftar sistem -> Cek fisik -> Jika ada ketidaksesuaian, input di halaman ini -> Stok terupdate sesuai kondisi fisik terbaru.
- **Role Access:** Guru (Read Only), Manager/Admin (Full Access).

### 3.8 Ruangan
- **Route:** `/ruangan`
- **Main Purpose:** Melacak persebaran aset di berbagai lokasi fisik (kelas, lab, kantor).
- **Data Displayed:** Nama Ruangan, Tipe (Inventaris/Operasional), Nama PIC, dan Total item barang di ruangan tersebut.
- **Detail Ruangan:** Menampilkan list barang unik di ruangan tersebut dan riwayat barang keluar yang masuk ke sana.
- **Role Access:** Manager (Ya), Admin (Ya), Guru (Tidak - Redirect).

### 3.9 Pindah Barang (Mutasi)
- **Route:** `/pindah-barang`
- **Main Purpose:** Mengelola perpindahan barang antar ruangan (misal: Kursi dari Ruang Guru ke Lab).
- **Workflow:** Pengajuan -> Validasi stok asal -> Review -> Persetujuan.
- **Data Displayed:** Ruangan Asal, Ruangan Tujuan, Barang, dan Jumlah.
- **Role Access:** Semua. Guru bisa mengajukan tapi tidak bisa menyetujui mutasi yang diajukan orang lain.

### 3.10 Modul Laporan (Log Tambah, Edit, Hapus)
- **Routes:** `/log-tambah`, `/log-edit`, `/log-hapus`
- **Main Purpose:** Akuntabilitas data dan pemantauan aktivitas user.
- **Layout:** Tabel dengan kolom: Tanggal, Tabel Terkait, Nama Data, Aksi, Catatan, dan Pelaksana (User).
- **Fitur Spesial (Log Hapus):** Terdapat tombol **Pulihkan (Restore)** untuk setiap baris data yang dihapus (Soft Delete).
- **Role Access:** Manager (Ya), Admin (Ya), Guru (Tidak - Redirect).

### 3.11 Admin - Akun
- **Route:** `/akun`
- **Main Purpose:** Manajemen identitas pengguna.
- **Main Actions:**
    - **Tambah Akun:** Menentukan username, email, dan role awal.
    - **Reset:** Mengembalikan password ke 'password' atau memaksa user ganti password.
    - **Link Ruangan:** Menugaskan user sebagai PIC ruangan tertentu.
- **Role Access:** Khusus Admin.

### 3.12 Admin - Pengaturan Sistem
- **Route:** `/website/pengaturan`
- **Main Purpose:** Konfigurasi "Brain" dari aplikasi.
- **Sections:**
    - **Identitas:** Nama Sistem (misal: "Gudang Permata") dan Nama Sekolah.
    - **Visual:** Upload logo sistem (mengganti logo di sidebar & login).
    - **Feature Toggles:** On/Off AI Chat, Google Login, OTP, PDF Export.
    - **Matriks Hak Akses:** Interface checkbox untuk mengatur 30+ permission per role.
    - **Backup:** Tombol download database SQL.
- **Role Access:** Khusus Admin.

---

## 4. Role Comparison

### 4.1 Guru (Teacher)
*   **Akses:** Terbatas pada modul inventaris dasar dan riwayat permintaan.
*   **Aksi:** View Kategori & Barang, Ajukan Penarikan (Keluar), Ajukan Pindah Barang, Ekspor data barang.
*   **Restriksi:** Tidak bisa masuk Dasbor, tidak bisa CRUD data master (Barang/Kategori), tidak bisa akses Log, tidak bisa kelola user.
*   **Flow:** Diterima di sistem -> Langsung diarahkan ke halaman Barang Keluar (Riwayat).

### 4.2 Manager
*   **Akses:** Seluruh modul operasional dan audit log.
*   **Aksi:** Kemampuan Guru + CRUD Barang/Kategori, Review & Approval Transaksi (Masuk/Keluar/Pindah), Kelola Ruangan, Lihat Audit Logs, Restore data terhapus.
*   **Restriksi:** Tidak bisa mengelola akun user lain, tidak bisa mengubah pengaturan global sistem, tidak bisa mengatur Matriks Hak Akses.

### 4.3 Admin
*   **Akses:** Otoritas mutlak atas seluruh sistem.
*   **Aksi:** Kemampuan Manager + Manajemen User, Pengaturan Identitas & Logo, Konfigurasi Fitur Global, Backup Database, dan **Pengaturan Matriks Hak Akses**.
*   **Kekuasaan Tertinggi:** Admin dapat "mengunci" atau "membuka" fitur bagi role lain melalui Matriks Hak Akses.

---

## 5. Main Workflows

### 5.1 Barang Masuk Workflow
1.  **Pencatatan:** Manager memasukkan data barang baru yang dibeli (pemasok, harga total, rincian barang).
2.  **Verifikasi:** Transaksi muncul di daftar dengan badge kuning "Pending". Stok sistem belum berubah.
3.  **Approval:** Manager lain atau Admin membuka detail, mengecek fisik barang, lalu klik "Setujui".
4.  **Update:** Status menjadi hijau "Disetujui", stok di tabel Barang bertambah otomatis, dan aksi dicatat di Log Tambah.

### 5.2 Barang Keluar Workflow
1.  **Request:** Guru mengisi form penarikan (misal: minta Spidol 10 buah untuk Kelas X).
2.  **Review:** Notifikasi muncul di Dashboard Manager.
3.  **Decision:** Manager menyetujui. Stok di gudang berkurang, dan di database Ruangan (Kelas X) tercatat penambahan stok barang tersebut.

### 5.3 Pindah Barang Workflow
- Digunakan untuk menggeser aset antar ruangan tanpa kembali ke gudang pusat.
- Memerlukan persetujuan Manager untuk memastikan mutasi tercatat secara administratif dan fisik.

### 5.4 Stok Opname Workflow
- Berbeda dengan mutasi, Opname hanya mengubah *status kondisi* barang di tempat yang sama.
- Contoh: Barang di Lab Komputer dari "Baik" menjadi "Rusak" karena pemakaian.

### 5.5 Account Management Workflow
1.  **Create:** Admin membuat user `budi` dengan role `teacher`.
2.  **Onboarding:** Budi login pertama kali -> diminta verifikasi email -> ganti password -> hubungkan ke Google (opsional).
3.  **Manage:** Jika Budi pindah tugas, Admin bisa mengubah role Budi menjadi `manager`.

### 5.6 Hak Akses Workflow
- Admin membuka matriks hak akses.
- Baris mewakili tindakan (misal: "Hapus Barang"), kolom mewakili Role.
- Centang pada perpotongan baris/kolom memberikan izin akses. Klik "Simpan" untuk menerapkan secara instan ke seluruh user di role tersebut.

---

## 6. Admin-Only Capabilities
- Akses halaman Manajemen Akun (`/akun`).
- Akses halaman Pengaturan Website & Matriks Hak Akses.
- Mengubah Nama & Logo Sistem.
- Melakukan Backup Database manual.
- Mengontrol aktivasi fitur global (AI, OTP, Google).

---

## 7. Manager-over-Guru Capabilities
- Akses ke Dashboard Statistik.
- Melakukan Approval/Review pada transaksi Masuk, Keluar, dan Pindah.
- Menambah/Edit/Hapus data master Barang & Kategori.
- Mengelola data Ruangan & PIC.
- Melihat Audit Log aktivitas pengguna lain.
- Memulihkan (Restore) data dari Log Hapus.

---

## 8. Important Observations / Notes
- **Inline UI:** Sistem menggunakan pola form inline (form muncul di halaman list) untuk Kategori dan Opname, mengurangi jumlah klik user.
- **Safety Net:** Penggunaan Soft Delete di seluruh sistem memastikan data tidak pernah benar-benar hilang secara tidak sengaja.
- **Export Consistency:** Semua modul utama memiliki fitur ekspor DOCX/PDF yang konsisten secara visual.
- **Indonesian Context:** Seluruh UI menggunakan bahasa Indonesia yang formal, cocok untuk lingkungan administrasi sekolah.

---

## 9. Penutup
Sistem Inventaris Gudang PH adalah aplikasi yang matang dengan pembagian tanggung jawab yang jelas antar peran. Penggunaan alur persetujuan (approval) memastikan akurasi data stok, sementara modul audit memberikan lapisan keamanan tambahan bagi pihak sekolah dalam menjaga aset mereka.
