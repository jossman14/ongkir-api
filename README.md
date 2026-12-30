# ongkir-api

API Laravel yang menyimpan daftar provinsi dan kota dari RajaOngkir lalu menyajikannya lewat
endpoint pencarian dengan autentikasi JWT. Data disajikan dari database sendiri; RajaOngkir
hanya dipanggil saat sinkronisasi.

Proyek ini belum menghitung ongkos kirim.

## Kebutuhan

- PHP 8.3 atau lebih baru (diuji dengan 8.4) dan Composer 2
- MySQL, atau SQLite untuk mencoba

## Pemasangan

```bash
composer install
cp .env.example .env            # sesuaikan database dan RAJAONGKIR_API_KEY
php artisan key:generate
php artisan jwt:secret
php artisan migrate
php artisan user:create admin@contoh.test   # sandi ditanyakan, minimal 12 karakter
php artisan fetch:rajaongkir_prov_city
php artisan serve
```

Tidak ada akun bawaan. `user:create` dengan email yang sudah ada mengganti sandinya.

## Konfigurasi

| Variabel | Kegunaan |
| --- | --- |
| `RAJAONGKIR_API_KEY` | Kunci Shipping Cost API dari <https://collaborator.komerce.id> |
| `RAJAONGKIR_BASE_URL` | Bawaan `https://rajaongkir.komerce.id/api/v1` |
| `JWT_SECRET` | Diisi oleh `php artisan jwt:secret` |
| `JWT_TTL` | Umur token dalam menit, bawaan 60 |
| `TRUSTED_PROXIES` | IP reverse proxy, dipisah koma. Tanpa ini semua klien terlihat ber-IP proxy |
| `CACHE_DRIVER` | Menyimpan pembatas percobaan masuk dan daftar token yang dicabut |

Jangan menjalankan `php artisan cache:clear` sembarangan di server: token yang sudah logout akan
berlaku lagi sampai kedaluwarsa. Untuk beban serentak gunakan `database` atau `redis`.

## Endpoint

Spesifikasi lengkap ada di [`docs/openapi.yaml`](docs/openapi.yaml). Semua selain login perlu
header `Authorization: Bearer <token>`.

| Metode | Jalur | Keterangan |
| --- | --- | --- |
| POST | `/api/login` | 3 kegagalan per email dan IP (20 per IP) lalu tunggu 30 menit |
| POST | `/api/register` | Membuat akun lain; hanya untuk yang sudah masuk |
| POST | `/api/logout` | Mencabut token |
| POST | `/api/refresh` | Menukar token yang **belum** kedaluwarsa |
| GET | `/api/search/provinces` | `?search=&per_page=&page=` |
| GET | `/api/search/provinces/{id}` | |
| GET | `/api/search/cities` | `?search=&province_id=&per_page=&page=` |
| GET | `/api/search/cities/{id}` | |

Semua parameter pencarian bersifat opsional. Tanpa `per_page` dan `page` seluruh data dikirim.
Bila dipakai, isi tetap berupa array dan info halaman ada di header `X-Total-Count`,
`X-Per-Page`, `X-Current-Page`, `X-Last-Page`.

```bash
curl -s -X POST http://127.0.0.1:8000/api/login -H 'Accept: application/json' \
  -d email=admin@contoh.test -d password='sandi-anda'
curl -s 'http://127.0.0.1:8000/api/search/cities?search=bandung' \
  -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN"
```

## Sinkronisasi data

API lama `api.rajaongkir.com` sudah
[dinyatakan tidak aktif](https://bantuan.komerce.id/id/article/update-raja-ongkir-per-1-juli-2025-o4ul7p/)
sejak Juli 2025. Perintah `fetch:rajaongkir_prov_city` memakai endpoint pengganti
`destination/province` dan `destination/city/{province_id}` (satu permintaan per provinsi,
perhatikan kuota harian paket Anda).

Adaptornya ditulis mengikuti [dokumentasi resmi](https://rajaongkir.com/docs) dan diuji dengan
respons tiruan. **Belum diuji dengan API asli.** Contoh respons kota di dokumentasi tampak berisi
nama kecamatan, jadi periksa hasil sinkronisasi pertama sebelum dipakai.

- Semua data diambil dulu; bila satu permintaan gagal, database tidak diubah dan perintah keluar
  dengan kode 1.
- ID wilayah Komerce **berbeda** dari ID RajaOngkir lama, dan tidak ada kolom Kabupaten/Kota
  (`type` menjadi kosong). Bila data lama masih ada, perintah menolak menimpanya.
  `--replace` mengganti seluruh data (baris yang tidak ada lagi dihapus lunak). Beri tahu klien
  yang menyimpan ID lama sebelum melakukannya.

## Memperbarui pemasangan lama

1. Cadangkan database. Pastikan PHP minimal 8.3.
2. `composer install`, lalu hapus `RAJAONGKIR_API_URI` dari `.env` dan isi variabel baru di atas.
3. Ganti `RAJAONGKIR_API_KEY` dan `JWT_SECRET` (`php artisan jwt:secret --force`). Semua token lama
   menjadi tidak berlaku.
4. `php artisan migrate`. Bila akun contoh versi lama masih memakai sandi bawaannya, sandi itu
   dinonaktifkan. Pasang sandi baru dengan `php artisan user:create <email>`, atau hapus akunnya.
5. `php artisan optimize:clear`.

Data wilayah yang sudah tersimpan tetap dipakai apa adanya.

## Perubahan perilaku yang terlihat klien

- Login dengan email tak terdaftar kini `401 Incorrect credentials.`, bukan `404 User not found.`
- Galat validasi `register` (400) kini objek JSON, bukan string berisi JSON.
- Sandi `register` minimal 12 karakter.
- `search/*` dibaca dari database, tidak lagi diteruskan ke RajaOngkir pada setiap permintaan.

## Pengujian

```bash
php artisan test        # SQLite dalam memori, tanpa panggilan ke luar
vendor/bin/pint --test
composer audit
```

## Struktur

- `routes/api.php` daftar endpoint
- `app/Http/Middleware` pemeriksaan JWT dan pembatas percobaan masuk
- `app/Repositories` pembacaan data wilayah
- `app/Services/RajaOngkirClient.php` adaptor API luar
- `app/Console/Commands` sinkronisasi dan pembuatan akun

Catatan audit: [`docs/SECURITY_AUDIT.md`](docs/SECURITY_AUDIT.md) dan
[`docs/RESEARCH.md`](docs/RESEARCH.md).
