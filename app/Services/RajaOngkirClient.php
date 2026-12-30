<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Adaptor untuk Shipping Cost API RajaOngkir (Komerce), endpoint "step by step".
 * https://rajaongkir.com/docs
 */
class RajaOngkirClient
{
    /** @return list<array{id: int, name: string}> */
    public function provinces(): array
    {
        return $this->get('destination/province');
    }

    /** @return list<array{id: int, name: string, zip_code?: string}> */
    public function cities(int $provinceId): array
    {
        return $this->get('destination/city/'.$provinceId, allowEmpty: true);
    }

    private function get(string $path, bool $allowEmpty = false): array
    {
        $key = config('services.rajaongkir.key');

        if (! $key) {
            throw new RuntimeException('RAJAONGKIR_API_KEY belum diisi.');
        }

        try {
            $body = Http::baseUrl(config('services.rajaongkir.base_url'))
                ->withHeaders(['key' => $key])
                ->acceptJson()
                // Header key tidak boleh ikut terbawa ke host lain.
                ->withoutRedirecting()
                ->connectTimeout(5)
                ->timeout(15)
                // Ulangi hanya untuk gangguan sementara; kunci salah atau kuota habis tidak.
                ->retry(3, 500, fn ($e) => $e instanceof ConnectionException
                    || ($e instanceof RequestException && $e->response->serverError()))
                ->get($path)
                ->throw()
                ->json();
        } catch (ConnectionException|RequestException $e) {
            $reason = $e instanceof RequestException ? 'HTTP '.$e->response->status() : 'tidak dapat terhubung';

            throw new RuntimeException("Permintaan $path gagal: $reason.");
        }

        $data = $body['data'] ?? null;
        $valid = is_array($data) && array_is_list($data) && ($allowEmpty || $data !== []);

        foreach ($valid ? $data : [] as $row) {
            $valid = $valid && is_array($row) && is_int($row['id'] ?? null) && $row['id'] > 0
                && is_string($row['name'] ?? null) && $row['name'] !== '';
        }

        if (! $valid) {
            throw new RuntimeException("Respons $path tidak sesuai bentuk yang diharapkan.");
        }

        return $data;
    }
}
