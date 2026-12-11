# UI MVP: remediasi dan serah-terima QA

Status 10 Desember 2026: remediasi QA-02–04 ditulis pada source, **belum diverifikasi secara fungsional**. Belum ada hasil lulus untuk aplikasi atau browser. Laporan QA awal tetap berlaku sampai retest.

## Perubahan pada source

- **QA-02:** halaman moderasi profil terpisah untuk pengguna dengan `Moderate:Profile`, dengan pemeriksaan `editProfile` di aksi dan service, batasan target super admin, validasi avatar, dan audit `profile_moderated`/`avatar_removed`. Profil sendiri menggunakan service yang sama. Halaman pengelolaan akun mengikuti `UserPolicy`: membuat akun, viewer secara default atau role baku terpilih, mengubah role, reset sandi, menonaktifkan/mengaktifkan akun, dan melihat login terakhir. Audit tidak menyimpan kata sandi. Token API dan remember token dicabut ketika akun dinonaktifkan atau kata sandi di-reset. Middleware panel memeriksa akses pada interaksi Livewire dan memeriksa hash sandi sesi. Login panel menormalisasi email dan mencatat waktu login.
- **QA-03:** filter memakai daftar hingga 10 kriteria penulis, dengan mode `any`, `primary`, dan `coauthor`, digabung AND; query UI dan API menggunakan `BookAuthorCriteria` yang memvalidasi mode dan ID.
- **QA-04:** benturan versi membuka konfirmasi overwrite atau pilihan memuat ulang. Versi yang ditemui saat konflik disimpan sebagai properti Livewire terkunci; server menolak versi yang berubah lagi. Service yang sudah ada menulis audit `overwritten` jika ada perubahan bermakna. Memuat ulang meminta konfirmasi karena membuang isian.
- **Restore:** pilihan untuk mengganti co-author membedakan penggunaan daftar lama dari daftar pengganti kosong. Statistik, grafik, dan aktivitas menampilkan pesan saat service gagal, bukan angka nol palsu. Daftar penulis menunjukkan foto dan informasi buku aktif yang dapat terdampak perubahan peran; detail buku menunjukkan sampul.
- Deviasi #11–12 yang sudah ada tidak dihapus: daftar arsip masih memakai filter dan pengelolaan peran bawaan memakai policy/service backend, belum menggunakan UI Shield.

## Verifikasi yang dijalankan

- PHP 8.4 sementara: sintaks **29 file PHP** yang diperiksa lulus; Pint `--test` pada area perubahan lulus; `composer validate --no-check-publish` lulus. Ini tidak membuktikan perilaku runtime.
- `tests/Feature/UiRemediationTest.php` ditambahkan untuk moderasi/audit/izin, pembuatan dan akses akun, gabungan filter, restore tanpa co-author, dan alur konflik/overwrite. Percobaan `php artisan test --filter=UiRemediationTest` **gagal sebelum bootstrap** karena `vendor/autoload.php` tidak ada. Tes belum berjalan, termasuk tes Livewire; kompatibilitas API Filament pada implementasi ini belum terkonfirmasi oleh eksekusi.
- Composer belum mempunyai lockfile/vendor karena laporan QA menyatakan resolusi ditolak advisori aktif. Tidak ada pemeriksaan keamanan yang dinonaktifkan. Docker daemon sebelumnya tidak aktif. Browser, keyboard, pembaca layar, ukuran layar, integrasi database, cache dan storage belum diuji.

## Sisa risiko dan cakupan

- Panel manajemen role/permission Shield belum diintegrasikan. Role baku dan pengelolaan akun memakai policy/service aplikasi; kesesuaian dengan tuntutan Shield memerlukan keputusan dan pengujian integrasi. Arsip masih memakai satu tabel dengan filter sebagaimana deviasi #11.
- Pembatalan sesi panel setelah reset kata sandi bergantung pada middleware autentikasi sesi dan perlu diuji dengan konfigurasi sebenarnya. Akun nonaktif diperiksa ulang, tetapi sesi server yang sudah ada tidak dihapus secara menyeluruh dari semua driver penyimpanan; uji skenario nonaktif lalu aktif kembali. Token API dicabut saat penonaktifan/reset.
- Timestamp dan nama field pada dialog konflik berasal dari audit terbaru, bukan perbandingan lengkap semua perubahan sejak versi pengguna. Periksa apakah cukup untuk UAT-009. Peringatan perubahan role penulis menyebut buku yang mungkin terdampak, sementara service menghitung dampak aktual saat transaksi.
- Data model backend menetapkan satu peran global pada setiap penulis. Karena itu skenario QA yang mengharapkan satu penulis yang sama menjadi penulis utama di satu buku dan co-author di buku lain perlu dicocokkan dengan batas model/spesifikasi sebelum dinyatakan lulus.
- Filter dan tampilan Filament memakai pagination bawaan, sedangkan API `BookSearch` memakai cursor. Periksa pencarian ISBN berformat, performa query dan pagination dengan PostgreSQL serta data besar. Aksesibilitas grafik, fallback gambar hilang, dan penanganan gangguan storage belum tervalidasi.

## Retest setelah lingkungan pulih

1. Pasang dependensi dengan audit aktif, siapkan database/cache/storage uji, jalankan migrasi dan seed serta `php artisan test --filter=UiRemediationTest` dan suite lengkap.
2. Uji empat role, URL langsung, pembuatan akun, perubahan role, password reset, penonaktifan, sesi lama dan reaktivasi. Periksa nama aktor/target/waktu/perubahan dalam audit; pastikan kata sandi tidak tercatat.
3. Uji moderasi nama/email/bio/avatar dan hapus avatar, validasi, pembedaan admin/super admin, juga percobaan editor/viewer tanpa izin. Uji upload serta kegagalan storage.
4. Uji filter any/primary/coauthor dan beberapa kriteria AND, validasi kriteria, filter lain dan visibilitas draft/arsip. Uji restore dengan slot asli, pengganti, daftar kosong, dan konflik ISBN/penerbit/penulis.
5. Uji dua sesi edit: benturan, batal, muat ulang, konfirmasi overwrite, perubahan ketiga sebelum konfirmasi, audit dan pembatasan izin. Pastikan data tidak ditimpa tanpa persetujuan.
6. Uji dashboard kosong dan gagal database/cache, login normalisasi, desktop/viewport sempit, keyboard, fokus dialog, pembaca layar, kontras serta indikator loading/error.
