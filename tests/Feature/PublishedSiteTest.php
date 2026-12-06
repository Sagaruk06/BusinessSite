<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublishedSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_published_site_is_publicly_accessible(): void
    {
        $business = User::factory()->create()->businesses()->create(['name' => 'Evidence Test', 'slug' => 'evidence-test']);
        $site = $business->sites()->create(['slug' => 'evidence-test-public', 'status' => 'published']);
        $site->sections()->create(['key' => 'hero', 'position' => 1, 'content' => ['title' => 'Evidence Test', 'body' => 'Verified copy.']]);

        $this->get(route('sites.public', $site))->assertOk()->assertSee('Evidence Test');
    }
}
