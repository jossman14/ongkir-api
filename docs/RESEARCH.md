# Riset

Diambil 29 Desember 2026 lewat `gh search repos` dan `gh api` (metadata, pohon berkas, dan isi berkas yang disebut). Tidak ada kode yang disalin. Lisensi adalah nilai SPDX dari API GitHub.

## Sumber resmi

- Laravel 13 dirilis 17 Maret 2026, PHP 8.3-8.6, perbaikan keamanan sampai 17 Maret 2028; Laravel 10 habis dukungan 4 Februari 2025 ([release notes](https://github.com/laravel/docs/blob/13.x/releases.md)).
- API lama RajaOngkir (V1) dinyatakan tidak aktif per 1 Juli 2025, masa migrasi diperpanjang sampai 20 Juli ([pengumuman Komerce](https://bantuan.komerce.id/id/article/update-raja-ongkir-per-1-juli-2025-o4ul7p/)).
- Endpoint baru: [provinsi](https://rajaongkir.com/docs/shipping-cost/endpoint-rajaongkir-for-form-base-calculate-cost/search_province), [kota](https://rajaongkir.com/docs/shipping-cost/endpoint-rajaongkir-for-form-base-calculate-cost/search_city). ID-nya berbeda dari V1 dan tidak ada kolom Kabupaten/Kota.
- Hitung ongkir terdokumentasi (`calculate/domestic-cost`, `calculate/district/domestic-cost`), tetapi memerlukan ID tujuan tingkat kecamatan/kelurahan yang belum disimpan aplikasi, dan contoh responsnya berupa templat. Dicatat saja, tidak ditambahkan.

## Repositori

| Repositori | Lisensi | Temuan | Keputusan |
| --- | --- | --- | --- |
| [kavist/rajaongkir](https://github.com/kavist/rajaongkir) | MIT | `BasicClient.php`: timeout 30 detik; galat API dilempar sebagai exception | Ide: timeout dan exception |
| [steevenz/rajaongkir](https://github.com/steevenz/rajaongkir) | MIT | `Rajaongkir.php`: masih ke `api.rajaongkir.com`, tipe akun starter | Tidak dipakai: API lama |
| [hrsetyono/wc-ongkir-indonesia](https://github.com/hrsetyono/wc-ongkir-indonesia) | GPL-3.0 | `includes/rajaongkir.php`: basis `pro.rajaongkir.com/api` | Tidak dipakai: API lama, GPL |
| [cahyadsn/db_rajaongkir](https://github.com/cahyadsn/db_rajaongkir) | MIT | README: dump provinsi/kota/kecamatan berkode RajaOngkir | Tidak dipakai: ID lama, data beku |
| [rizalafani/rajaongkirlaravel](https://github.com/rizalafani/rajaongkirlaravel) | tidak ada | `src/app/Api.php`: cURL manual | Tidak dipakai: tanpa lisensi |
| [blissjaspis/laravel-rajaongkir-komerce](https://github.com/blissjaspis/laravel-rajaongkir-komerce) | MIT | `RajaOngkir.php`: `destination/province`, `destination/city/{id}`, `timeout`, `throw()`, retry opsional; config memakai `RAJAONGKIR_BASE_URL` | Ide: konfirmasi jalur dan nama env; paket tidak dipasang, cukup dua endpoint |
| [manh21/rajaongkir-laravel](https://github.com/manh21/rajaongkir-laravel) | MIT | `RajaOngkir.php`: ongkir memakai `destination/domestic-destination` dan ID tujuan, hasil di-cache | Ide: ongkir butuh ID tujuan, jadi tidak ditambahkan sekarang |
| [hilmoo/shippingking](https://github.com/hilmoo/shippingking) | MIT | README: tiruan lokal Shipping Cost API Komerce v1, data dari cahyadsn/wilayah | Tidak dipakai: `Http::fake` cukup; berguna untuk uji manual |
| [Arseno25/rajaongkir-mcp-server](https://github.com/Arseno25/rajaongkir-mcp-server) | MIT | `src/client.py`: autentikasi header `key`, timeout dapat diatur | Ide: konfirmasi nama header |
| [rifkyekayama/rajaongkir-laravel](https://github.com/rifkyekayama/rajaongkir-laravel) | MIT | `RESTClient.php`: basis starter/basic/pro lama | Tidak dipakai: API lama |
| [therour/rajaongkir-laravel](https://github.com/therour/rajaongkir-laravel) | MIT | `App/RajaOngkir.php`: `json_decode` langsung tanpa periksa status | Tidak dipakai: pola yang justru diperbaiki |
| [hok00age/rajaongkir-php](https://github.com/hok00age/rajaongkir-php) | tidak ada | `src/RajaOngkir.php`: basis `http://` tanpa TLS | Tidak dipakai |
| [cahyadsn/wilayah](https://github.com/cahyadsn/wilayah) | MIT | README: kode wilayah menurut Kepmendagri 300.2.2-2430 Tahun 2025 | Ide: sumber bila butuh data wilayah resmi; ID berbeda dari ongkir |
| [emsifa/api-wilayah-indonesia](https://github.com/emsifa/api-wilayah-indonesia) | tidak ada | `web/public/openapi.yml`: OpenAPI 3.1.0 untuk data statis | Ide: versi spesifikasi 3.1 |
| [laravolt/indonesia](https://github.com/laravolt/indonesia) | MIT | `CitiesSeeder.php`: `upsert` per potongan lewat query builder | Ide dipakai: upsert bertahap |
| [azishapidin/indoregion](https://github.com/azishapidin/indoregion) | MIT | `IndoRegionProvinceSeeder.php`: `DB::table()->insert` sehingga ID sumber bertahan | Ide: jangan lewat mass assignment model |
| [edopandoyo/wilayah-indonesia-api](https://github.com/edopandoyo/wilayah-indonesia-api) | tidak ada | `provinces.service.ts`: `findAll` tanpa paginasi, `NotFoundException` untuk kode asing | Tidak dipakai |
| [vermaysha/laravel-wilayah-indonesia](https://github.com/vermaysha/laravel-wilayah-indonesia) | tidak ada | `SyncDBCommand.php`: unduh CSV lalu `upsert` berdasarkan kode | Ide: sinkronisasi idempoten |
| [ibnumardini/wilayah-indonesia-api](https://github.com/ibnumardini/wilayah-indonesia-api) | Apache-2.0 | `modules/province/handler.go`: 404 terpisah untuk data tak ada | Tidak dipakai: perilaku sudah ada |
| [nekoding/wilayah-indonesia](https://github.com/nekoding/wilayah-indonesia) | NOASSERTION | `wilayah_cli/cli.py`: memuat dump wilayah ke PostgreSQL | Tidak dipakai: beda kebutuhan |
| [PHP-Open-Source-Saver/jwt-auth](https://github.com/PHP-Open-Source-Saver/jwt-auth) | MIT | `composer.json`: illuminate ^12\|^13, PHP ^8.3; `JWTGuard::attempt` tidak meratakan waktu | Dipakai (2.10); hash semu ditambahkan di login |
| [tymondesigns/jwt-auth](https://github.com/tymondesigns/jwt-auth) | MIT | `composer.json`: illuminate ^9 sampai ^13 | Tidak dipakai: tak perlu ganti paket |
| [laravel/sanctum](https://github.com/laravel/sanctum) | MIT | `Guard.php`: token tersimpan di DB dengan kedaluwarsa | Tidak dipakai: tak ada token Sanctum yang diterbitkan, paket dibuang |
| [laravel/fortify](https://github.com/laravel/fortify) | MIT | `LoginRateLimiter.php`: `RateLimiter` bawaan, periksa `is_string` pada nama pengguna | Ide dipakai: tanpa paket |
| [laravel/breeze](https://github.com/laravel/breeze) | MIT | `LoginRequest::throttleKey`: email dinormalkan + IP, hitungan dihapus saat sukses | Dipakai: pola kunci pembatas |
| [spatie/laravel-query-builder](https://github.com/spatie/laravel-query-builder) | MIT | README: `allowedFilters`/`allowedSorts` | Tidak dipakai: hanya empat parameter |
| [saloonphp/saloon](https://github.com/saloonphp/saloon) | MIT | `composer.json`: kerangka SDK di atas Guzzle | Tidak dipakai: HTTP client Laravel cukup |
| [dedoc/scramble](https://github.com/dedoc/scramble) | MIT | `composer.json`: OpenAPI otomatis, Laravel ^10 sampai ^13 | Tidak dipakai: satu berkas tulis tangan plus tes rute |
| [knuckleswtf/scribe](https://github.com/knuckleswtf/scribe) | MIT | `composer.json`: dokumentasi dari kode, Laravel sampai ^13 | Tidak dipakai: sama |
| [DarkaOnLine/L5-Swagger](https://github.com/DarkaOnLine/L5-Swagger) | MIT | `composer.json`: Laravel ^12.1\|^13, membawa swagger-ui | Tidak dipakai: antarmuka tidak dibutuhkan |
| [vyuldashev/laravel-openapi](https://github.com/vyuldashev/laravel-openapi) | MIT | `composer.json`: Laravel hanya sampai ^12 | Tidak dipakai: belum mendukung 13 |
| [Ark4ne/laravel-openapi-generator](https://github.com/Ark4ne/laravel-openapi-generator) | MIT | `composer.json`: khusus Laravel ^13 | Tidak dipakai: dependensi tambahan tak perlu |
| [spatie/laravel-failed-job-monitor](https://github.com/spatie/laravel-failed-job-monitor) | MIT | README: notifikasi job antrean gagal | Tidak dipakai: sinkronisasi manual, kode keluar cukup |
| [laravel/laravel](https://github.com/laravel/laravel) | tidak ada | `composer.json`: PHP ^8.3, framework ^13, PHPUnit ^12.5 | Dipakai: acuan versi |
