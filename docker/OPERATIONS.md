# Operasional BMP

Kredensial contoh hanya untuk lokal. Setelah Laravel dan dependensi tersedia, jalankan `make up-build`, `make artisan cmd="key:generate"`, lalu `make migrate`. Jangan jalankan SQL DDL dan migrasi pada database yang sama: keduanya membuat objek yang sama. Placeholder menjawab 503 pada `/up` dan `/health`; worker tidak sehat sampai kode dan dependensi tersedia.

Runtime memilih Octane/RoadRunner jika tersedia, atau `artisan serve` untuk lokal. Siapkan Octane dan konfigurasi RoadRunner sebelum produksi. Endpoint `/up` atau `/health` harus menjawab 2xx. Healthcheck worker hanya memantau proses; pantau queue lag, log dan error secara terpisah.

CI berada di root repo aplikasi. Jika dijalankan dari repo induk, konfigurasi path dan direktori kerja perlu disesuaikan. Commit `composer.lock` dan `pnpm-lock.yaml`, serta siapkan Pint, Prettier dan test. Build CI memerlukan runner Docker-in-Docker dengan TLS dan sertifikat bersama. Pipeline baru memverifikasi build, belum deploy otomatis.

Pisahkan dev, staging dan production; gunakan secret manager dan variabel CI terlindungi untuk APP_KEY dan kredensial. Nonaktifkan debug dan ganti semua kredensial contoh di luar lokal. Gunakan image immutable, uji di staging sebelum rollout bertahap, dan siapkan rollback ke image sebelumnya setelah memeriksa kompatibilitas migrasi. Rollback kode tidak otomatis membatalkan migrasi. Tentukan SLO, alert, backup, dan uji pemulihan sesuai target layanan.
