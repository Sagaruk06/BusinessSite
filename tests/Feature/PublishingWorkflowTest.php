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
        $source = $business->sources()->create(['url' => 'https://example.test', 'type' => 'official_website', 'status' => 'extracted']);
        $business->facts()->create([
            'business_source_id' => $source->id,
            'field' => 'business_name',
            'value' => 'Publish Test',
            'status' => 'verified',
        ]);
        $site = $business->sites()->create(['slug' => 'publish-test-site', 'status' => 'draft']);
        $site->sections()->create(['key' => 'hero', 'position' => 1, 'content' => ['title' => 'Publish Test', 'body' => 'Verified.', 'fact_refs' => ['business_name']]]);

        $this->actingAs($user)->post(route('sites.publish', $site))->assertRedirect();
        $this->assertDatabaseHas('generated_sites', ['id' => $site->id, 'status' => 'published']);
        $this->get(route('sites.public', $site))->assertOk();
        $this->actingAs($user)->delete(route('sites.unpublish', $site))->assertRedirect();
        $this->get(route('sites.public', $site))->assertNotFound();
    }

    public function test_owner_cannot_publish_a_site_with_only_empty_sections(): void
    {
        $user = User::factory()->create();
        $business = $user->businesses()->create(['name' => 'Empty Site Test', 'slug' => 'empty-site-test']);
        $site = $business->sites()->create(['slug' => 'empty-site-test-site', 'status' => 'draft']);
        $site->sections()->create(['key' => 'hero', 'position' => 1, 'content' => ['title' => '', 'body' => '', 'cta' => '']]);

        $this->actingAs($user)
            ->post(route('sites.publish', $site))
            ->assertStatus(422);
        $this->assertDatabaseHas('generated_sites', ['id' => $site->id, 'status' => 'draft']);
    }

    public function test_unreviewed_generated_content_cannot_be_published_until_owner_attests_to_fact_review(): void
    {
        $user = User::factory()->create();
        $business = $user->businesses()->create(['name' => 'Review Gate', 'slug' => 'review-gate']);
        $source = $business->sources()->create(['url' => 'https://example.test', 'type' => 'official_website', 'status' => 'extracted']);
        $business->facts()->create([
            'business_source_id' => $source->id,
            'field' => 'business_name',
            'value' => 'Review Gate',
            'status' => 'verified',
        ]);
        $site = $business->sites()->create(['slug' => 'review-gate-site', 'status' => 'draft']);
        $section = $site->sections()->create([
            'key' => 'hero',
            'position' => 1,
            'content' => [
                'title' => 'Review Gate',
                'body' => 'Generated copy awaiting owner fact review.',
                'fact_refs' => ['business_name'],
                'fact_reviewed' => false,
            ],
        ]);

        $this->actingAs($user)
            ->post(route('sites.publish', $site))
            ->assertStatus(422);
        $this->assertDatabaseHas('generated_sites', ['id' => $site->id, 'status' => 'draft']);

        $this->patch(route('sites.sections.review', [$site, $section]), [])
            ->assertSessionHasErrors('confirm_verified');
        $this->patch(route('sites.sections.review', [$site, $section]), ['confirm_verified' => '1'])
            ->assertRedirect();
        $this->assertDatabaseHas('website_sections', [
            'id' => $section->id,
            'content->fact_reviewed' => true,
        ]);

        $this->post(route('sites.publish', $site))->assertRedirect();
        $this->get(route('sites.public', $site))
            ->assertOk()
            ->assertSee('Generated copy awaiting owner fact review.');
    }
}
