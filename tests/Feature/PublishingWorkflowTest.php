<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublishingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_publish_and_unpublish_a_site(): void
    {
        $user = User::factory()->create();
        $business = $user->businesses()->create(['name' => 'Publish Test', 'slug' => 'publish-test']);
        $site = $business->sites()->create(['slug' => 'publish-test-site', 'status' => 'draft']);
        $site->sections()->create(['key' => 'hero', 'position' => 1, 'content' => ['title' => 'Publish Test', 'body' => 'Verified.']]);

        $this->actingAs($user)->post(route('sites.publish', $site))->assertRedirect();
        $this->assertDatabaseHas('generated_sites', ['id' => $site->id, 'status' => 'published']);
        $this->get(route('sites.public', $site))->assertOk();
        $this->actingAs($user)->delete(route('sites.unpublish', $site))->assertRedirect();
        $this->get(route('sites.public', $site))->assertNotFound();
    }
}
