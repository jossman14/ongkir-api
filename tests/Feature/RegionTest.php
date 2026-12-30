<?php

namespace Tests\Feature;

use App\Models\Province;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRegions();
        $this->withToken(auth('api')->login($this->user()));
    }

    public function test_province_list_keeps_the_existing_shape(): void
    {
        $this->getJson('/api/search/provinces')->assertOk()->assertExactJson([
            ['province_id' => '1', 'province' => 'Bali'],
            ['province_id' => '21', 'province' => 'Nanggroe Aceh Darussalam (NAD)'],
        ])->assertHeaderMissing('X-Total-Count');
    }

    public function test_city_detail_keeps_the_existing_shape(): void
    {
        $this->getJson('/api/search/cities/2')->assertOk()->assertExactJson([
            'city_id' => '2',
            'province_id' => '21',
            'province' => 'Nanggroe Aceh Darussalam (NAD)',
            'type' => 'Kabupaten',
            'city_name' => 'Aceh Barat Daya',
            'postal_code' => '23764',
        ]);
    }

    public function test_province_detail(): void
    {
        $this->getJson('/api/search/provinces/21')->assertOk()
            ->assertExactJson(['province_id' => '21', 'province' => 'Nanggroe Aceh Darussalam (NAD)']);
    }

    public function test_unknown_and_malformed_ids_are_not_found(): void
    {
        foreach (['600', '1abc', 'abc', '-1'] as $id) {
            $this->getJson("/api/search/provinces/$id")->assertNotFound()->assertExactJson(['message' => 'Province not found']);
            $this->getJson("/api/search/cities/$id")->assertNotFound()->assertExactJson(['message' => 'City not found']);
        }
    }

    public function test_search_and_province_filter(): void
    {
        $this->getJson('/api/search/cities?search=barat')->assertOk()->assertJsonCount(2);
        $this->getJson('/api/search/cities?province_id=1')->assertOk()->assertJsonPath('0.city_name', 'Badung')->assertJsonCount(1);
        $this->getJson('/api/search/provinces?search=bal')->assertOk()->assertJsonCount(1);
        $this->getJson('/api/search/cities?search=zzz')->assertOk()->assertExactJson([]);
    }

    public function test_search_treats_wildcards_literally(): void
    {
        foreach (['%25', '_', '!'] as $term) {
            $this->getJson("/api/search/cities?search=$term")->assertOk()->assertExactJson([]);
        }
    }

    public function test_pagination_is_optional_and_reported_in_headers(): void
    {
        $this->getJson('/api/search/cities?per_page=2&page=2')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.city_id', '17')
            ->assertJsonPath('0.postal_code', '')
            ->assertHeader('X-Total-Count', 3)
            ->assertHeader('X-Per-Page', 2)
            ->assertHeader('X-Current-Page', 2)
            ->assertHeader('X-Last-Page', 2);
    }

    public function test_list_without_paging_returns_everything(): void
    {
        Province::insert(array_map(fn ($id) => ['province_id' => $id, 'province' => "P$id"], range(100, 139)));

        $this->getJson('/api/search/provinces')->assertOk()->assertJsonCount(42);
        $this->getJson('/api/search/provinces?page=1')->assertOk()->assertJsonCount(25);
    }

    public function test_bad_query_parameters_are_rejected(): void
    {
        foreach (['per_page=0', 'per_page=101', 'page=x', 'province_id=abc', 'search[]=a'] as $query) {
            $this->getJson("/api/search/cities?$query")->assertStatus(422);
        }
    }
}
