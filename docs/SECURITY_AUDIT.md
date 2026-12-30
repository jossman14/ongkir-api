# Audit keamanan

Tanggal: 29-30 Desember 2026. Cakupan: seluruh kode aplikasi, dan dependensi Composer.
Tidak ada pengujian terhadap server atau API pihak ketiga.

## Perlu tindakan pemilik

Saat memasang versi ini, ganti kunci API RajaOngkir dan jalankan `php artisan jwt:secret --force` di
setiap pemasangan lama, lalu cabut kunci sebelumnya.

## Temuan sebelum perbaikan

| Tingkat | Temuan | Status | Tes regresi |
| --- | --- | --- | --- |
| Tinggi | Akun contoh dengan sandi yang dipublikasikan | Diperbaiki: seeder dihapus, sandi bawaan dinonaktifkan lewat migrasi | `AccountTest` |
| Tinggi | Laravel 10 habis dukungan dan 23 paket beradvisori | Diperbaiki: Laravel 13, 0 advisori | `composer audit` di CI |
| Sedang | Penguncian akun bisa dipicu orang lain; tidak ada batas masuk per IP | Diperbaiki: kunci email+IP dan batas per IP | `LoginTest` |
| Rendah | Email terdaftar bisa ditebak dari status 404/401 | Diperbaiki | `LoginTest` |
| Rendah | Pesan exception JWT dikirim ke klien; contoh `.env` menyalakan debug | Diperbaiki | - |
| Rendah | Log, sesi, dan cache aplikasi ikut dilacak git | Diperbaiki (dihapus dari pelacakan) | - |

Bila pemasangan lama memakai akun contoh, periksa juga tabel `users` untuk akun yang tidak dikenal:
siapa pun yang pernah masuk bisa membuat akun lain.

Bug fungsional yang berpengaruh pada keamanan: nama kelas middleware JWT salah huruf besar-kecil
sehingga semua rute terlindung gagal 500 di Linux (gagal tertutup), dan pada Carbon 3 perhitungan
jendela kunci lama akan mengunci akun tanpa batas waktu. Keduanya sudah diperbaiki.

## Hasil pemindaian

| Alat | Sebelum | Sesudah |
| --- | --- | --- |
| `composer audit` | 141 advisori, 23 paket | 0 |
| `osv-scanner` | 79 kelompok advisori | 0 |
| `semgrep` | 1 (hash contoh di factory, bukan rahasia) | 0 |
| `gitleaks`, berkas proyek | 0 | 0 |

## Sisa risiko

- Penebakan sandi terdistribusi dari banyak IP (termasuk rotasi alamat IPv6) hanya tertahan oleh
  panjang sandi.
- Dengan `CACHE_DRIVER=file` penghitung tidak atomik; gunakan `database` atau `redis` bila ramai.
- Tidak ada peran pengguna: setiap akun yang sudah masuk bisa membuat akun lain.
- Mengganti sandi tidak mencabut token yang sudah terbit (bisa diperpanjang sampai 14 hari).
  Untuk mencabut semuanya, ganti `JWT_SECRET`.
- `php artisan cache:clear` menghapus daftar token yang dicabut.
- CORS mengizinkan semua origin. Token dikirim lewat header, bukan cookie, jadi situs lain tidak
  bisa memakai sesi pengguna.
- Adaptor API Komerce belum diuji terhadap layanan asli.
