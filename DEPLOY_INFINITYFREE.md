# Panduan Deployment ke InfinityFree (Hosting Gratis)

Website ini dibangun menggunakan Pure PHP (Tanpa Framework) sehingga sangat ringan dan mudah di-deploy. Berikut langkah-langkahnya:

## 1. Persiapan Database
1. Login ke panel InfinityFree (cPanel).
2. Masuk ke menu **MySQL Databases**.
3. Buat database baru, misalnya dengan nama `iname_db`.
4. Catat detail berikut:
   - **MySQL Hostname** (biasanya `sqlXXX.infinityfree.com`)
   - **MySQL Database Name**
   - **MySQL Username**
   - **MySQL Password** (sama dengan password akun VPanel/FTP Anda)

## 2. Upload File
1. Buka **Online File Manager** di InfinityFree atau gunakan aplikasi FTP (FileZilla).
2. Masuk ke folder `htdocs`.
3. Hapus file `index2.html` atau file default lainnya jika ada.
4. Upload **semua folder dan file** dari source code project ini ke dalam `htdocs`.

   Struktur di `htdocs` harusnya terlihat seperti ini:
   ```
   /admin
   /assets
   /config
   /lib
   /public
   /routes
   /uploads
   /views
   install.php
   README.md
   ```

## 3. Instalasi Website
1. Buka browser dan akses domain Anda (contoh: `namadomain.infinityfreeapp.com`).
2. Karena file `index.php` utama berada di folder `public`, Anda mungkin melihat daftar folder. Klik file `install.php`.
   - Atau akses langsung: `namadomain.infinityfreeapp.com/install.php`
3. Masukkan detail database yang sudah dicatat pada langkah 1.
4. Klik **Install**. Script akan membuat tabel dan data default secara otomatis.
5. Jika berhasil, Anda akan diarahkan untuk login.

## 4. Konfigurasi Akhir (PENTING)
Agar website langsung terbuka saat domain diakses (tanpa harus masuk folder `public`):

### Opsi A: Redirect Sederhana (Paling Mudah)
Buat file `index.php` baru di root folder `htdocs` (di luar folder `public`) dengan isi:
```php
<?php
header("Location: public/");
exit;
```
*(Catatan: Ini akan membuat URL website menjadi `domain.com/public`)*

### Opsi B: Konfigurasi .htaccess (Profesional)
Buat file `.htaccess` di folder root `htdocs` dengan isi berikut untuk mengarahkan root ke public tanpa mengubah URL terlihat:
```apache
RewriteEngine On
RewriteRule ^$ public/ [L]
RewriteRule (.*) public/$1 [L]
```

## 5. Login Admin
- **URL Login:** `namadomain.infinityfreeapp.com/public/index.php?page=login`
- **Username:** `admin`
- **Password:** `admin123`

## Troubleshooting Umum InfinityFree

**1. "403 Forbidden" saat akses folder uploads**
InfinityFree memiliki fitur keamanan yang kadang memblokir akses langsung ke file gambar jika tidak ada index file. Script ini sudah otomatis membuat `index.php` kosong di setiap folder upload baru untuk keamanan.

**2. "413 Request Entity Too Large" (Gagal Upload)**
InfinityFree membatasi ukuran upload (biasanya 10MB). Script ini sudah membatasi ukuran gambar (resize otomatis) agar hemat space, tapi pastikan file PDF dokumen yang diupload tidak melebihi 10MB.

**3. Session Expired Terlalu Cepat**
Sistem "Remember Me" di website ini menggunakan Cookie yang bertahan 7 hari, namun Session PHP di server gratisan mungkin timeout lebih cepat. Jika tiba-tiba logout, silakan login kembali.

**4. Error FPDF / PDF Kosong**
Pastikan folder `lib/fpdf` dan `lib/font` terupload dengan sempurna. Font file kadang korup saat upload FTP mode ASCII. Gunakan mode **Binary** saat upload file `.php` font atau `.z` di dalam folder FPDF.

## Keamanan Folder Uploads
Pastikan folder `/uploads` memiliki permission `755` (bisa diatur di File Manager - klik kanan folder - Permissions).
