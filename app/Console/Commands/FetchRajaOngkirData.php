<?php

namespace App\Console\Commands;

use App\Models\City;
use App\Models\Province;
use App\Services\RajaOngkirClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class FetchRajaOngkirData extends Command
{
    protected $signature = 'fetch:rajaongkir_prov_city
        {--replace : Ganti seluruh data, termasuk bila ID lama sekarang menunjuk wilayah lain}';

    protected $description = 'Fetch Informasi Provinsi dan Kota dari RajaOngkir';

    public function handle(RajaOngkirClient $api): int
    {
        // Ambil semuanya dulu; database hanya disentuh bila seluruh permintaan berhasil.
        try {
            [$provinces, $cities] = $this->download($api);

            if ($cities === []) {
                throw new RuntimeException('Sumber tidak mengirim satu kota pun.');
            }
        } catch (RuntimeException $e) {
            $this->error('Gagal mengambil data, database tidak diubah. '.$e->getMessage());

            return self::FAILURE;
        }

        if (! $this->option('replace') && $this->changesMeaningOfIds($provinces, $cities)) {
            $this->error('ID yang sudah tersimpan kini menunjuk wilayah lain (ID Komerce berbeda dari RajaOngkir lama).');
            $this->error('Database tidak diubah. Jalankan dengan --replace bila klien Anda siap memakai ID baru.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($provinces, $cities) {
            // upsert lewat query builder mempertahankan ID dari sumber.
            Province::upsert($provinces, ['province_id'], ['province', 'deleted_at']);

            foreach (array_chunk($cities, 500) as $chunk) {
                City::upsert($chunk, ['city_id'], ['province_id', 'province', 'type', 'city_name', 'postal_code', 'deleted_at']);
            }

            if ($this->option('replace')) {
                City::whereNotIn('city_id', array_column($cities, 'city_id'))->delete();
                Province::whereNotIn('province_id', array_column($provinces, 'province_id'))->delete();
            }
        });

        $empty = array_diff(array_column($provinces, 'province_id'), array_column($cities, 'province_id'));

        if ($empty !== []) {
            $this->warn('Provinsi tanpa kota dari sumber, ID: '.implode(', ', $empty));
        }

        $this->info(sprintf('Tersimpan %d provinsi dan %d kota.', count($provinces), count($cities)));

        return self::SUCCESS;
    }

    private function download(RajaOngkirClient $api): array
    {
        $provinces = $cities = [];

        foreach ($api->provinces() as $province) {
            $provinces[] = [
                'province_id' => $province['id'],
                'province' => $province['name'],
                'deleted_at' => null,
            ];

            foreach ($api->cities($province['id']) as $city) {
                $zip = (string) ($city['zip_code'] ?? '');

                $cities[] = [
                    'city_id' => $city['id'],
                    'province_id' => $province['id'],
                    'province' => $province['name'],
                    'type' => '', // API baru tidak mengirim Kabupaten/Kota
                    'city_name' => $city['name'],
                    'postal_code' => in_array($zip, ['', '0'], true) ? null : $zip,
                    'deleted_at' => null,
                ];
            }
        }

        return [$provinces, $cities];
    }

    private function changesMeaningOfIds(array $provinces, array $cities): bool
    {
        $differs = function ($stored, array $rows, string $key, string $name) {
            $incoming = array_column($rows, $name, $key);

            foreach ($stored as $id => $current) {
                if (isset($incoming[$id]) && mb_strtolower($incoming[$id]) !== mb_strtolower($current)) {
                    return true;
                }
            }

            return false;
        };

        return $differs(Province::withTrashed()->pluck('province', 'province_id'), $provinces, 'province_id', 'province')
            || $differs(City::withTrashed()->pluck('city_name', 'city_id'), $cities, 'city_id', 'city_name');
    }
}
