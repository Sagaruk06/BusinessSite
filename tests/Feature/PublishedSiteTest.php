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
        $source = $business->sources()->create(['url' => 'https://example.test', 'type' => 'official_website', 'status' => 'extracted']);
        $business->facts()->create([
            'business_source_id' => $source->id,
            'field' => 'business_name',
            'value' => 'Evidence Test',
            'status' => 'verified',
        ]);
        $site = $business->sites()->create(['slug' => 'evidence-test-public', 'status' => 'published']);
        $site->sections()->create(['key' => 'hero', 'position' => 1, 'content' => ['title' => 'Evidence Test', 'body' => 'Verified copy.', 'fact_refs' => ['business_name']]]);
        $site->sections()->create(['key' => 'empty', 'position' => 2, 'content' => ['title' => '', 'body' => '', 'cta' => '']]);

        $response = $this->get(route('sites.public', $site))->assertOk()->assertSee('Evidence Test')->assertSee('Verified copy.');

        $this->assertSame(1, substr_count($response->getContent(), '<section'));
    }

    public function test_public_page_uses_category_theme_and_only_shows_verified_contact_facts(): void
    {
        $business = User::factory()->create()->businesses()->create([
            'name' => 'Verified Bakery',
            'slug' => 'verified-bakery',
            'profile' => ['category' => 'bakery'],
        ]);
        $source = $business->sources()->create([
            'url' => 'https://example.test/about',
            'type' => 'official_website',
            'status' => 'extracted',
        ]);
        $business->facts()->create([
            'business_source_id' => $source->id,
            'field' => 'business_name',
            'value' => 'Verified Bakery',
            'status' => 'verified',
        ]);
        $business->facts()->create([
            'business_source_id' => $source->id,
            'field' => 'phone',
            'value' => '+1 555 010 2020',
            'status' => 'candidate',
        ]);
        $site = $business->sites()->create(['slug' => 'verified-bakery-public', 'status' => 'published']);
        $site->sections()->create([
            'key' => 'hero',
            'position' => 1,
            'content' => ['title' => 'Verified Bakery', 'body' => 'Only verified details appear.', 'fact_refs' => ['business_name']],
        ]);
        $site->sections()->create([
            'key' => 'contact',
            'position' => 2,
            'content' => ['title' => 'Contact', 'body' => '+1 555 010 2020', 'fact_refs' => ['phone']],
        ]);

        $this->get(route('sites.public', $site))
            ->assertOk()
            ->assertSee('business-site--bakery')
            ->assertSee('https://example.test/about')
            ->assertDontSee('+1 555 010 2020')
            ->assertDontSee('Contact details');
    }

    public function test_existing_section_editor_content_renders_through_the_public_template(): void
    {
        $user = User::factory()->create();
        $business = $user->businesses()->create(['name' => 'Editor Test', 'slug' => 'editor-test']);
        $source = $business->sources()->create(['url' => 'https://example.test', 'type' => 'official_website', 'status' => 'extracted']);
        $business->facts()->create([
            'business_source_id' => $source->id,
            'field' => 'business_name',
            'value' => 'Editor Test',
            'status' => 'verified',
        ]);
        $site = $business->sites()->create(['slug' => 'editor-test-public', 'status' => 'published']);
        $section = $site->sections()->create([
            'key' => 'hero',
            'position' => 1,
            'content' => ['title' => 'Editor Test', 'body' => 'Original copy.', 'fact_refs' => ['business_name']],
        ]);

        $this->actingAs($user)
            ->patch(route('sites.sections.update', [$site, $section]), [
                'title' => 'Updated introduction',
                'body' => 'Owner-edited copy.',
                'cta' => '',
            ])
            ->assertRedirect();

        $this->get(route('sites.public', $site))
            ->assertNotFound();

        $this->actingAs($user)
            ->patch(route('sites.sections.review', [$site, $section]), ['confirm_verified' => '1'])
            ->assertRedirect();

        $this->get(route('sites.public', $site))
            ->assertOk()
            ->assertSee('Updated introduction')
            ->assertSee('Owner-edited copy.');
    }
}
