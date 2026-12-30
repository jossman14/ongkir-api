<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Province;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class FetchRajaOngkirTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = 'https://rajaongkir.test/api/v1';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.rajaongkir.key' => 'kunci-uji', 'services.rajaongkir.base_url' => self::BASE]);
        Sleep::fake();
    }

    private function ok(array $data)
    {
        return Http::response(['meta' => ['code' => 200, 'status' => 'success'], 'data' => $data]);
    }

    private function fakeUpstream(): void
    {
        Http::fake([
            self::BASE.'/destination/province' => $this->ok([
                ['id' => 12, 'name' => 'BANTEN'],
                ['id' => 6, 'name' => 'JAWA BARAT'],
            ]),
            self::BASE.'/destination/city/12' => $this->ok([['id' => 901, 'name' => 'SERANG', 'zip_code' => '42100']]),
            self::BASE.'/destination/city/6' => $this->ok([['id' => 55, 'name' => 'BOGOR', 'zip_code' => '0']]),
        ]);
    }

    public function test_it_stores_the_ids_sent_by_the_source_and_is_repeatable(): void
    {
        $this->fakeUpstream();

        $this->artisan('fetch:rajaongkir_prov_city')->assertExitCode(0);
        $this->artisan('fetch:rajaongkir_prov_city')->assertExitCode(0);

        $this->assertSame([6, 12], Province::orderBy('province_id')->pluck('province_id')->all());
        $this->assertSame([55, 901], City::orderBy('city_id')->pluck('city_id')->all());
        $this->assertSame(['city_id' => '55', 'province_id' => '6', 'province' => 'JAWA BARAT', 'type' => '', 'city_name' => 'BOGOR', 'postal_code' => ''], City::find(55)->toApi());
        Http::assertSent(fn (Request $request) => $request->hasHeader('key', 'kunci-uji'));
    }

    public function test_server_errors_are_retried_then_reported_without_writing(): void
    {
        Http::fake(['*' => Http::response('', 503)]);

        $this->artisan('fetch:rajaongkir_prov_city')->expectsOutputToContain('HTTP 503')->assertExitCode(1);

        Http::assertSentCount(3);
        $this->assertDatabaseCount('provinces', 0);
    }

    public function test_a_rejected_key_is_not_retried(): void
    {
        Http::fake(['*' => Http::response(['meta' => ['code' => 401], 'data' => null], 401)]);

        $this->artisan('fetch:rajaongkir_prov_city')->assertExitCode(1);

        Http::assertSentCount(1);
    }

    public function test_a_connection_failure_is_reported(): void
    {
        Http::fake(['*' => Http::failedConnection()]);

        $this->artisan('fetch:rajaongkir_prov_city')->expectsOutputToContain('tidak dapat terhubung')->assertExitCode(1);
    }

    public function test_a_failure_halfway_leaves_the_database_untouched(): void
    {
        Http::fake([
            self::BASE.'/destination/province' => $this->ok([['id' => 12, 'name' => 'BANTEN']]),
            self::BASE.'/destination/city/12' => Http::response('', 500),
        ]);

        $this->artisan('fetch:rajaongkir_prov_city')->assertExitCode(1);

        $this->assertDatabaseCount('provinces', 0);
    }

    public function test_an_unexpected_response_shape_is_rejected(): void
    {
        foreach ([['rajaongkir' => ['results' => []]], ['data' => []], ['data' => [['id' => 'x', 'name' => 'A']]], ['data' => ['id' => 1]]] as $body) {
            Http::swap(new Factory);
            Http::fake(['*' => Http::response($body)]);

            $this->artisan('fetch:rajaongkir_prov_city')->assertExitCode(1);
        }

        $this->assertDatabaseCount('provinces', 0);
    }

    public function test_redirects_are_not_followed(): void
    {
        Http::fake(['*' => Http::response('', 302, ['Location' => 'https://lain.test/'])]);

        $this->artisan('fetch:rajaongkir_prov_city')->assertExitCode(1);

        Http::assertSentCount(1);
    }

    public function test_one_empty_province_is_reported_but_an_empty_source_is_refused(): void
    {
        Http::fake([
            self::BASE.'/destination/province' => $this->ok([['id' => 1, 'name' => 'A'], ['id' => 2, 'name' => 'B']]),
            self::BASE.'/destination/city/1' => $this->ok([['id' => 5, 'name' => 'KOTA']]),
            self::BASE.'/destination/city/2' => $this->ok([]),
        ]);
        $this->artisan('fetch:rajaongkir_prov_city')->expectsOutputToContain('tanpa kota')->assertExitCode(0);

        Http::swap(new Factory);
        Http::fake([
            self::BASE.'/destination/province' => $this->ok([['id' => 1, 'name' => 'A']]),
            self::BASE.'/destination/city/1' => $this->ok([]),
        ]);
        $this->artisan('fetch:rajaongkir_prov_city --replace')->assertExitCode(1);

        $this->assertDatabaseCount('cities', 1);
        $this->assertNotSoftDeleted('cities', ['city_id' => 5]);
    }

    public function test_without_a_key_nothing_is_sent(): void
    {
        config(['services.rajaongkir.key' => null]);
        Http::fake();

        $this->artisan('fetch:rajaongkir_prov_city')->assertExitCode(1);

        Http::assertNothingSent();
    }

    public function test_old_ids_are_only_reassigned_with_replace(): void
    {
        $this->seedRegions();
        Province::insert(['province_id' => 6, 'province' => 'DI Yogyakarta']);
        $this->fakeUpstream();

        $this->artisan('fetch:rajaongkir_prov_city')->expectsOutputToContain('--replace')->assertExitCode(1);
        $this->assertSame('DI Yogyakarta', Province::find(6)->province);
        $this->assertDatabaseCount('cities', 3);

        $this->artisan('fetch:rajaongkir_prov_city --replace')->assertExitCode(0);
        $this->assertSame('JAWA BARAT', Province::find(6)->province);
        $this->assertSame([6, 12], Province::orderBy('province_id')->pluck('province_id')->all());
        $this->assertSame([55, 901], City::orderBy('city_id')->pluck('city_id')->all());
        $this->assertSoftDeleted('cities', ['city_id' => 1], deletedAtColumn: 'deleted_at');
    }

    public function test_a_soft_deleted_row_is_restored(): void
    {
        $this->fakeUpstream();
        $this->artisan('fetch:rajaongkir_prov_city')->assertExitCode(0);
        City::find(901)->delete();

        $this->artisan('fetch:rajaongkir_prov_city')->assertExitCode(0);

        $this->assertNotNull(City::find(901));
    }
}
