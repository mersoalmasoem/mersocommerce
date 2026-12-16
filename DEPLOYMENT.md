# Deployment MERSO — XAMPP Windows (lokal/LAN)

Dokumen operasional untuk menjalankan MERSO (Laravel 12, PHP 8.2, MariaDB 10.4,
Apache XAMPP) di lingkungan lokal/LAN. Bagian yang bergantung pada provider
hosting/jaringan/SMTP ditandai **[PROVIDER]** — nilai di bagian itu belum
diketahui dan tidak boleh dikarang; isi sesuai provider Anda.

> File `.env` asli **tidak pernah** di-commit. Template produksi tersedia di
> `.env.production.example` (tanpa secret) — salin ke `.env` **di server saja**.

## 1. Persyaratan server

| Komponen | Kebutuhan | Catatan terverifikasi lokal |
| --- | --- | --- |
| PHP | `^8.2` (`composer.json`) | Lokal teruji PHP 8.2.12; `composer check-platform-reqs` hijau |
| Ekstensi PHP | `ctype, dom, fileinfo, filter, gd, hash, iconv, json, libxml, mbstring, openssl, pcre, phar, session, simplexml, tokenizer, xml, xmlreader, xmlwriter, zip, zlib, pdo_mysql` | Wajib khusus: `zip`+`gd`+`xml` untuk ekspor XLSX (PhpSpreadsheet), `pdo_mysql` untuk MariaDB, `fileinfo`/`gd` untuk validasi & upload gambar |
| Database | MariaDB 10.4 / MySQL kompatibel | Lokal: MariaDB XAMPP 10.4 |
| Composer | 2.x | — |
| Node.js + npm | Node 22 LTS **versi ≥22.12.0** (disarankan rilis LTS terkini; 22.0–22.11 tidak kompatibel), atau jalur 20 `^20.19.0` — keduanya syarat Vite 7 | `package.json` tidak mem-pin versi; build lokal terverifikasi menghasilkan `public/build/manifest.json` |
| Web server | Apache dengan docroot ke folder `public/` | Jangan arahkan docroot ke root proyek (`.env`/`storage` bisa terjangkau web) |

Pengaturan `php.ini` yang relevan (lokal XAMPP terverifikasi):
`upload_max_filesize=10M` (validasi upload aplikasi maksimal 10240 KB — naikkan bila perlu),
`post_max_size` harus lebih besar dari upload (lokal `12M`), `memory_limit=512M`
(ekspor spreadsheet), `max_execution_time` wajar untuk request ekspor.
Timezone aplikasi dikunci `UTC` di `config/app.php` — pastikan timezone server/DB
konsisten dan sadari timestamp tersimpan dalam UTC.

## 2. Instalasi dependensi & build frontend

Dari root proyek di server:

```powershell
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

- `npm ci` memakai `package-lock.json` (reprodusibel). Sesudah build, pastikan
  `public\build\manifest.json` ada. Lupa build frontend = error
  `ViteManifestNotFoundException` / halaman tanpa gaya.
- Di lingkungan pengembangan, `composer install` (dengan dev) + `npm run dev` boleh dipakai.

## 3. Konfigurasi environment produksi

1. Periksa dulu dengan `Test-Path .env` di server. **Hanya bila hasilnya `False`** salin template:
   `Copy-Item .env.production.example .env`. Bila `.env` sudah ada, **jangan jalankan ulang
   perintah salin ini** — `Copy-Item` menimpa file lama tanpa prompt. Bila penggantian memang
   disengaja, backup `.env` lama (terenkripsi, akses terbatas) lebih dulu dan lakukan hanya
   dengan persetujuan.
2. Isi nilai server-saja (template sudah aman: `APP_ENV=production`,
   `APP_DEBUG=false`, `LOG_LEVEL=warning`, `SESSION_SECURE_COOKIE=true`).
   Jangan pernah men-commit `.env` yang terisi (sudah masuk `.gitignore`).
3. Kunci aplikasi **hanya untuk instalasi baru**: `php artisan key:generate`.
   Jangan men-generate ulang `APP_KEY` pada server yang sudah berjalan
   (sesi/cookie lama invalid; butuh jendela maintenance).
4. Nilai penting:
   - `APP_URL` = URL final **https** yang dipakai pengguna. Salah nilai merusak
     tautan email reset password dan URL storage.
   - `DB_*` = kredensial MariaDB khusus aplikasi (bukan root bila bisa dihindari).
   - `SESSION_SECURE_COOKIE=true` **hanya** bila seluruh situs HTTPS. Bila masih
     HTTP lokal, cookie sesi tidak akan terkirim dan login gagal berulang —
     set `false` untuk HTTP murni, `true` begitu HTTPS aktif.
   - `MAIL_*` = SMTP Anda (bagian 6). Default bawaan Laravel `log` tidak
     mengirim email sungguhan.

## 4. Apache: document root ke `public/`

Contoh vhost XAMPP minimal **[PROVIDER]** (sesuaikan path/domain):

```apache
<VirtualHost *:80>
    ServerName domain-anda.example
    DocumentRoot "C:/xampp/htdocs/mersocommerce/public"
    <Directory "C:/xampp/htdocs/mersocommerce/public">
        Options -Indexes
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

- Folder `public/` sudah memuat `.htaccess` internal Laravel.
- Folder proyek (`storage/`, `.env`, `vendor/`) harus **di luar** docroot.
- Akses LAN: sesuaikan binding/firewall Windows **[PROVIDER]**.

## 5. Migration yang aman

> **PERINGATAN — SELESAIKAN SEMUA BERIKUTNYA SEBELUM BLOK DI BAWAH:**
>
> 1. Backup terbaru (bagian 9) sudah dibuat **dan** restore-nya sudah diverifikasi
>    berhasil di database sementara.
> 2. Ada **persetujuan eksplisit** untuk menjalankan migration di server ini.
> 3. Bila server berisi data, migration dijalankan dalam jendela maintenance.
>
> Blok berikut sengaja **tanpa `--force`**, sehingga Laravel tetap meminta konfirmasi
> di environment production. Jangan mengakali prompt tersebut.

Urutan di server baru:

```powershell
php artisan migrate:status
php artisan migrate
php artisan migrate:status
```

- Dilarang di produksi berisi data: `migrate:fresh`, `db:wipe`, `rollback`
  massal, `truncate` — kecuali prosedur pemulihan yang disetujui sadar risiko.
- `php artisan db:seed` di produksi hanya setelah review: seeder katalog
  bersifat aman terhadap stok berjalan, tetapi tetap mengubah data katalog,
  dan `DatabaseSeeder` membuat akun seed terpublikasi (bagian 10).

## 6. Storage link, permission, dan cache

```powershell
php artisan storage:link
```

- Di Windows, perintah ini membuat junction dari `public\storage` ke
  `storage\app\public`. Bila gagal, jalankan Command Prompt sebagai
  Administrator atau aktifkan Developer Mode Windows. Tanpa link ini semua
  gambar produk/kategori/QRIS akan 404.
- Pastikan server web (user Apache) dapat **menulis** ke `storage/` dan
  `bootstrap/cache/`. Di Windows hal ini umumnya mengikuti izin folder;
  di Linux **[PROVIDER]** atur `chown`/`chmod` yang sesuai.
- Sesudah perubahan env/kode di produksi:

```powershell
php artisan optimize
```

  (`optimize` menjalankan `config:cache`, `route:cache`, `view:cache`,
  `event:cache`.) Untuk troubleshooting gunakan `php artisan optimize:clear`.

## 7. SMTP [PROVIDER]

Konfigurasi generik — isi dari provider Anda, contoh nilai di
`.env.production.example` hanya placeholder:

```
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp.provider-anda.example
MAIL_PORT=587
MAIL_USERNAME=pengguna-smtp-anda
MAIL_PASSWORD=<hanya di server>
MAIL_FROM_ADDRESS=noreply@domain-anda.example
```

Uji setelah konfigurasi: alur *Lupa Kata Sandi* pada akun uji harus tiba di
inbox (bukan hanya tercatat di `storage/logs/laravel.log` — itu perilaku
mailer `log` lokal). Bila di balik provider yang mewajibkan TLS eksplisit/
port 465, sesuaikan `MAIL_SCHEME`/`MAIL_PORT` sesuai dokumentasi provider.

## 8. HTTPS & trusted proxy [PROVIDER]

- Terbitkan sertifikat untuk domain final **[PROVIDER]**, arahkan Apache ke
  sertifikat itu, lalu set `APP_URL=https://...` dan `SESSION_SECURE_COOKIE=true`.
- Aplikasi saat ini **tidak** memasang `trustProxies`/force-scheme khusus.
  Bila MERSO berada di belakang reverse-proxy/proxy load-balancer yang
  mengakhiri TLS, deteksi skema bisa keliru (URL `http`, cookie tak aman) —
  itu perubahan kode terpisah dan harus diputuskan sadar, bukan sekadar config.

## 9. Backup dan restore

Yang wajib dibackup sebagai satu paket: (1) database MariaDB, (2) folder
`storage/app/public` (semua upload), (3) file `.env` server (enkripsi & batasi akses).

Seluruh perintah di bagian ini adalah **PowerShell Windows** (5.1/7), dijalankan dari
root proyek. Jangan mencampurnya dengan sintaks CMD.

### 9a. Catat jumlah data, lalu backup database

Sebelum dump, catat jumlah baris kunci sebagai pembanding saat verifikasi restore.
Simpan outputnya bersama file backup (di luar folder web). Bila memungkinkan jalankan
saat trafik berhenti / dalam maintenance, supaya jumlah tidak berubah di antara
pencatatan dan dump:

```powershell
& "C:\xampp\mysql\bin\mysql.exe" -u root -p -N -e "SELECT 'users', COUNT(*) FROM mersocommerce.users UNION ALL SELECT 'products', COUNT(*) FROM mersocommerce.products UNION ALL SELECT 'orders', COUNT(*) FROM mersocommerce.orders UNION ALL SELECT 'stock_movements', COUNT(*) FROM mersocommerce.stock_movements;"
```

Backup database memakai `--result-file`, **bukan** redirection output shell:
Windows PowerShell 5.1 dapat menulis output native executable sebagai UTF-16LE
sehingga file SQL rusak. Nama file memakai timestamp unik dan perintah menolak
menimpa file backup yang sudah ada:

```powershell
$stamp = Get-Date -Format "yyyyMMdd-HHmmss"
$dbDump = "backup\mersocommerce-$stamp.sql"
New-Item -ItemType Directory -Force backup | Out-Null
if (Test-Path $dbDump) { throw "File backup sudah ada, menolak menimpa: $dbDump" }
& "C:\xampp\mysql\bin\mysqldump.exe" -u root -p --single-transaction --routines --triggers --result-file=$dbDump mersocommerce
if ($LASTEXITCODE -ne 0) { throw "mysqldump gagal dengan exit code $LASTEXITCODE" }
Get-Item $dbDump
```

Pastikan perintah selesai tanpa error dan `Get-Item` menunjukkan ukuran file bukan
nol sebelum backup dianggap sah.

Backup upload (PowerShell), dengan perlindungan anti-timpa yang sama:

```powershell
$stamp = Get-Date -Format "yyyyMMdd-HHmmss"
$zipDump = "backup\uploads-$stamp.zip"
if (Test-Path $zipDump) { throw "File backup sudah ada, menolak menimpa: $zipDump" }
Compress-Archive -Path storage\app\public\* -DestinationPath $zipDump
Get-Item $zipDump
```

- Simpan backup **di luar folder web** dan di media/lokasi kedua; backup yang
  satu disk dengan server tidak melindungi dari kerusakan disk.
- Jadwalkan harian via Task Scheduler **[PROVIDER/lingkungan]** bila diinginkan;
  retensi yang disarankan: harian 7 hari, mingguan 4 minggu (kebijakan Anda).

### 9b. Restore dan verifikasi — database produksi tidak disentuh lebih dulu

Prosedur wajib ini **selalu** lewat database sementara. Database produksi hanya
boleh ditimpa setelah semua langkah verifikasi di bawah cocok **dan** ada
persetujuan eksplisit pada jendela maintenance.

1. **Backup keadaan produksi saat ini terlebih dahulu** dengan prosedur 9a
   (termasuk pencatatan jumlah data). Tanpa backup terbaru yang selesai sukses,
   berhenti di sini.
2. **Catat charset dan collation database asli**, misalnya:

   ```powershell
   & "C:\xampp\mysql\bin\mysql.exe" -u root -p -e "SHOW CREATE DATABASE mersocommerce;"
   ```

3. **Buat database sementara** dengan charset/collation yang sama persis dengan
   hasil langkah 2 (contoh di bawah memakai `utf8mb4` / `utf8mb4_unicode_ci` —
   sesuaikan dengan output `SHOW CREATE DATABASE` Anda). Periksa ulang ejaan
   nama target sebelum menekan Enter; perintah ini hanya boleh menyasar
   database sementara:

   ```powershell
   & "C:\xampp\mysql\bin\mysql.exe" -u root -p -e "CREATE DATABASE mersocommerce_restore_check CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   ```

4. **Import dump ke database sementara.** Metode `source` dibaca langsung oleh
   klien `mysql.exe` dari file, sehingga tidak bergantung pada redirection shell
   maupun encoding PowerShell. Ganti nama file dengan dump yang sebenarnya
   (nama unik bertimestamp dari langkah 9a, relatif terhadap root proyek):

   ```powershell
   & "C:\xampp\mysql\bin\mysql.exe" -u root -p mersocommerce_restore_check -e "source backup/mersocommerce-YYYYMMDD-HHMMSS.sql"
   ```

5. **Verifikasi isi database sementara** — jumlah tabel dan jumlah baris kunci
   harus sama dengan catatan langkah 9a:

   ```powershell
   & "C:\xampp\mysql\bin\mysql.exe" -u root -p mersocommerce_restore_check -e "SELECT COUNT(*) AS jumlah_tabel FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'mersocommerce_restore_check'; SELECT 'users', COUNT(*) FROM mersocommerce_restore_check.users UNION ALL SELECT 'products', COUNT(*) FROM mersocommerce_restore_check.products UNION ALL SELECT 'orders', COUNT(*) FROM mersocommerce_restore_check.orders UNION ALL SELECT 'stock_movements', COUNT(*) FROM mersocommerce_restore_check.stock_movements;"
   ```

   Periksa juga sampel baris kunci (misalnya akun super admin dan produk
   terbaru) benar-benar ada, bukan hanya jumlah yang cocok.
6. **Gerbang persetujuan restore produksi.** Bila semua angka cocok, restore
   produksi baru boleh dijadwalkan dalam jendela maintenance dengan
   **persetujuan eksplisit**. Dokumen ini sengaja **tidak** menyediakan perintah
   import ke database produksi yang siap copy-paste, agar tidak ada perintah
   destruktif yang bisa tidak sengaja diarahkan ke nama database yang salah.
   Operator yang menyiapkannya wajib: (a) memeriksa ulang nilai `DB_DATABASE`
   di `.env` server dan nama target yang diketik, idealnya dikonfirmasi orang
   kedua; (b) memastikan backup langkah 1 adalah backup terbaru sebelum import;
   (c) setelah import: kembalikan `storage/app/public` dan `.env`, jalankan
   `php artisan optimize`, lalu uji login dan satu halaman katalog.
7. **Hapus database sementara secara manual** (misalnya lewat phpMyAdmin)
   hanya setelah nama database terkonfirmasi benar. Dokumen ini sengaja tidak
   menyediakan perintah penghapusannya.

## 10. Akun Super Admin & akun seed

Buat super admin pertama dari shell server (prompt password tersembunyi,
minimal 8 karakter, ada konfirmasi):

```powershell
php artisan merso:create-super-admin
```

- Perintah yang sama dapat menaikkan akun pelanggan yang sudah ada menjadi
  super admin (dengan konfirmasi). Jalankan hanya dari shell server tepercaya.
- **Peringatan:** `DatabaseSeeder` membuat akun terpublikasi
  `test@example.com` / `password` (level customer). Akun **tidak boleh**
  digunakan di produksi. Akun ini tidak pernah dirotasi otomatis oleh seeder.
  Menghapus akun dari *seeder* memerlukan persetujuan terpisah; prosedur aman
  untuk akun yang sudah terlanjur ada di server produksi adalah sebagai berikut.

### Prosedur aman penanganan akun seed

1. **Backup dulu** dengan prosedur bagian 9a. Jangan menghapus atau mengubah
   akun apa pun sebelum backup terbaru selesai sukses.
2. **Identifikasi akun berdasarkan email yang persis sama:**

   ```powershell
   & "C:\xampp\mysql\bin\mysql.exe" -u root -p mersocommerce -e "SELECT id, email, role FROM users WHERE email = 'test@example.com';"
   ```

   Catat `id` dan `role`. Bila tidak ada baris, akun seed tidak ada — selesai.
   Bila `role` bukan `customer`, **berhenti**: jangan hapus, investigasi dulu
   siapa yang mengubah akun tersebut.
3. **Periksa relasi orders sebelum keputusan apa pun.** Kolom `orders.user_id`
   memakai `restrictOnDelete`, sehingga akun yang sudah memiliki transaksi
   **tidak dapat dihapus** selama order-nya ada:

   ```powershell
   & "C:\xampp\mysql\bin\mysql.exe" -u root -p mersocommerce -e "SELECT COUNT(*) AS jumlah_orders FROM orders WHERE user_id = (SELECT id FROM users WHERE email = 'test@example.com');"
   ```

4. **Bila `jumlah_orders` lebih besar dari 0: jangan hapus akun.** Jangan
   menghapus order-nya, dan jangan menonaktifkan foreign key untuk memaksanya.
   Perlakukan akun sebagai dinonaktifkan dengan rotasi password — tabel `users`
   **tidak memiliki** kolom status aktif/nonaktif, jadi jangan mengarang atau
   mengasumsikan adanya kolom seperti itu. Rotasi dilakukan dari shell server
   tepercaya lewat Tinker (cast `hashed` pada model `User` akan meng-hash
   nilai acak berikut; password asli menjadi tidak diketahui siapa pun):

   ```powershell
   php artisan tinker
   ```

   ```php
   $user = App\Models\User::where('email', 'test@example.com')->firstOrFail();
   $user->password = Illuminate\Support\Str::random(64);
   $user->save();
   Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $user->id)->delete();
   ```

   Langkah terakhir menginvalidasi sesi yang sedang berjalan milik akun
   tersebut. Setelah itu verifikasi bahwa login dengan password lama
   (`password`) gagal dan tidak ada sesi tersisa untuk `user_id` tersebut.
5. **Bila `jumlah_orders` sama dengan 0:** backup terbaru sudah dibuat pada
   langkah 1. Catat juga jumlah total user saat ini sebagai pembanding,
   lalu hapus **hanya** akun seed dengan klausa seleksi persis email dan role
   (maksimal satu baris). Pemindaian/where yang persis ini memastikan data
   pengguna lain tidak ikut terhapus. Perlu diketahui: alamat milik akun ini
   sendiri akan ikut terhapus (cascade), sedangkan cart dan stock movement
   miliknya menjadi null saat akun dihapus:

   ```powershell
   & "C:\xampp\mysql\bin\mysql.exe" -u root -p mersocommerce -e "DELETE FROM users WHERE email = 'test@example.com' AND role = 'customer' LIMIT 1;"
   ```

6. **Verifikasi hasil:** ulangi query langkah 2 (harus kosong untuk jalur
   hapus, atau password sudah terotasi untuk jalur langkah 4), pastikan jumlah
   total user hanya berkurang satu pada jalur hapus, dan pastikan akun super
   admin tetap bisa login.
7. **Jangan menjalankan `DatabaseSeeder` / `db:seed` ulang di produksi setelah
   pembersihan** — seeder memakai `firstOrCreate` berdasarkan email, sehingga
   akun seed akan tercipta kembali bila email-nya sudah hilang/berubah. Bila
   seeding terpaksa diulang, ulangi seluruh prosedur ini sesudahnya.

## 11. Menjalankan aplikasi

- XAMPP: mulai Apache + MySQL dari XAMPP Control Panel; aplikasi disajikan
  dari docroot `public/` (bagian 4).
- LAN/dev: `php artisan serve --host=0.0.0.0 --port=8000` hanya untuk
  pengembangan/pengujian jaringan lokal.
- Queue: **saat ini tidak ada job antrean yang dipakai aplikasi**, jadi worker
  tidak wajib. Bila kelak ada job, jalankan `php artisan queue:work` sebagai
  service terpisah dan pantau tabel `jobs`.
- Scheduler: belum ada task terjadwal yang terdaftar (`routes/console.php`
  hanya berisi contoh bawaan). Bila kelak ditambah task, panggil
  `php artisan schedule:run` tiap menit lewat Task Scheduler/cron **[PROVIDER]**.
- Session/cache memakai database; tidak butuh Redis.

## 12. Checklist keamanan pra-go-live

- [ ] `php artisan about` menunjukkan Environment `production` dan Debug Mode `DISABLED`.
- [ ] `.env` di server saja, tak terlacak Git; tak ada secret di source/dokumen.
- [ ] Docroot hanya `public/`; `.env`/`storage` tak terjangkau web.
- [ ] `APP_URL` HTTPS final; cookie sesi `secure` aktif; sertifikat berlaku **[PROVIDER]**.
- [ ] Metode pembayaran yang aktif **sudah terkonfigurasi** (rekening/QRIS terisi)
      — checkout menolak yang belum terkonfigurasi, jadi tanpa ini checkout tak bisa dipakai.
- [ ] SMTP teruji (email reset password sungguhan tiba).
- [ ] Super admin dibuat via CLI; akun seed `test@example.com` dihapus/dirotasi bila ada.
- [ ] Backup pertama dibuat **dan** restore-nya diverifikasi (bagian 9).
- [ ] Header keamanan HTTP (CSP/HSTS/X-Frame) dipasang di Apache **[PROVIDER]**
      — aplikasi saat ini tidak memasangnya sendiri.

## 13. Troubleshooting dasar

| Gejala | Periksa |
| --- | --- |
| Error 500 | `storage\logs\laravel.log`; pastikan `APP_DEBUG=false` di produksi; `php artisan optimize:clear` |
| Gambar produk 404 | `php artisan storage:link`; folder `public\storage` menunjuk ke `storage\app\public` |
| Halaman tanpa gaya / `ViteManifestNotFoundException` | Jalankan `npm ci`, lalu `npm run build`; pastikan ada `public\build\manifest.json` |
| Login berulang gagal padahal sandi benar | `SESSION_SECURE_COOKIE` vs skema situs (HTTPS?); `APP_URL` benar |
| Reset password tak tiba | `MAIL_MAILER` bukan `log`; uji SMTP (bagian 7) |
| Koneksi database gagal | `DB_HOST/PORT/DATABASE/USERNAME` di `.env`; service MariaDB/MySQL jalan |
| Perubahan `.env` tak berpengaruh | `php artisan optimize:clear` lalu `php artisan optimize` |
| Upload gagal | `upload_max_filesize`/`post_max_size` php.ini; izin tulis `storage/` |
