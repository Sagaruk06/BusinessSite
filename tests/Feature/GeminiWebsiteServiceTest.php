<?php

namespace Tests\Feature;

use App\Jobs\RegenerateWebsiteSection;
use App\Models\User;
use App\Services\GeminiWebsiteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeminiWebsiteServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_generation_uses_verified_facts_and_normalizes_category_aware_sections(): void
    {
        config()->set('services.gemini.key', 'test-key');
        config()->set('services.gemini.model', 'test-model');

        $business = User::factory()->create()->businesses()->create([
            'name' => 'Coffee House',
            'slug' => 'coffee-house',
            'profile' => ['category' => 'coffee_shop'],
        ]);
        $source = $business->sources()->create(['type' => 'official_website', 'status' => 'extracted']);
        $business->facts()->create([
            'business_source_id' => $source->id,
            'field' => 'business_name',
            'value' => 'Coffee House',
            'status' => 'verified',
        ]);
        $business->facts()->create([
            'business_source_id' => $source->id,
            'field' => 'service',
            'value' => 'Unverified tasting service',
            'status' => 'candidate',
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [[
                        'text' => json_encode([
                            'sections' => [
                                [
                                    'key' => 'hero',
                                    'title' => 'Unverified premium coffee',
                                    'body' => 'A concise description.',
                                    'cta' => 'Book a tasting',
                                    'layout' => 'unknown-layout',
                                    'fact_refs' => ['business_name'],
                                ],
                                [
                                    'key' => 'services',
                                    'title' => 'Services',
                                    'body' => 'Unverified service details.',
                                    'cta' => '',
                                    'layout' => 'cards',
                                    'fact_refs' => ['service'],
                                ],
                            ],
                        ]),
                    ]]],
                ]],
            ]),
        ]);

        $sections = app(GeminiWebsiteService::class)->generate($business);

        $this->assertCount(1, $sections);
        $this->assertSame('Coffee House', $sections[0]['title']);
        $this->assertNull($sections[0]['cta']);
        $this->assertSame('editorial', $sections[0]['layout']);
        $this->assertSame(['business_name'], $sections[0]['fact_refs']);
        Http::assertSent(function ($request): bool {
            $prompt = $request['contents'][0]['parts'][0]['text'];

            return str_contains($prompt, 'visual design hint only')
                && str_contains($prompt, 'Do not infer or invent')
                && str_contains($prompt, 'Coffee House')
                && ! str_contains($prompt, 'Unverified tasting service');
        });
    }

    public function test_generation_does_not_call_gemini_without_verified_facts(): void
    {
        config()->set('services.gemini.key', 'test-key');
        Http::fake();

        $business = User::factory()->create()->businesses()->create([
            'name' => 'New Business',
            'slug' => 'new-business',
        ]);

        try {
            app(GeminiWebsiteService::class)->generate($business);
            $this->fail('Generation should require verified evidence.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Verify at least one', $exception->getMessage());
        }

        Http::assertNothingSent();
    }

    public function test_generation_does_not_call_gemini_when_verified_facts_conflict(): void
    {
        config()->set('services.gemini.key', 'test-key');
        Http::fake();

        $business = User::factory()->create()->businesses()->create([
            'name' => 'Conflicting Business',
            'slug' => 'conflicting-business',
        ]);
        $source = $business->sources()->create(['type' => 'official_website', 'status' => 'extracted']);
        $upload = $business->sources()->create(['type' => 'upload_pdf', 'status' => 'extracted']);
        $business->facts()->create([
            'business_source_id' => $source->id,
            'field' => 'business_name',
            'value' => 'Conflicting Business',
            'status' => 'verified',
        ]);
        $business->facts()->create([
            'business_source_id' => $source->id,
            'field' => 'phone',
            'value' => '+1 555 010 1111',
            'status' => 'verified',
        ]);
        $business->facts()->create([
            'business_source_id' => $upload->id,
            'field' => 'phone',
            'value' => '+1 555 010 2222',
            'status' => 'candidate',
        ]);

        try {
            app(GeminiWebsiteService::class)->generate($business);
            $this->fail('Generation should stop while facts conflict.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('conflicting facts', $exception->getMessage());
        }

        Http::assertNothingSent();
    }

    public function test_manually_approved_candidate_is_available_to_generation(): void
    {
        config()->set('services.gemini.key', 'test-key');
        config()->set('services.gemini.model', 'test-model');

        $user = User::factory()->create();
        $business = $user->businesses()->create(['name' => 'Coffee House', 'slug' => 'approved-fact-test']);
        $source = $business->sources()->create(['type' => 'official_website', 'status' => 'extracted']);
        $business->facts()->create([
            'business_source_id' => $source->id,
            'field' => 'business_name',
            'value' => 'Coffee House',
            'status' => 'verified',
        ]);
        $approvedFact = $business->facts()->create([
            'business_source_id' => $source->id,
            'field' => 'product_name',
            'value' => 'Oak Roast — ₹500',
            'status' => 'candidate',
        ]);
        $business->facts()->create([
            'business_source_id' => $source->id,
            'field' => 'product_name',
            'value' => 'Unreviewed Blend',
            'status' => 'candidate',
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [[
                        'text' => json_encode([
                            'sections' => [[
                                'key' => 'hero',
                                'title' => 'Coffee House',
                                'body' => 'Oak Roast is available.',
                                'cta' => 'Explore verified details',
                                'layout' => 'split',
                                'fact_refs' => ['business_name', 'product_name'],
                            ]],
                        ]),
                    ]]],
                ]],
            ]),
        ]);

        $this->actingAs($user)
            ->patch(route('businesses.facts.review', [$business, $approvedFact]), ['status' => 'verified'])
            ->assertRedirect();

        app(GeminiWebsiteService::class)->generate($business);

        $this->assertDatabaseHas('business_facts', ['id' => $approvedFact->id, 'status' => 'verified']);
        Http::assertSent(function ($request): bool {
            $prompt = $request['contents'][0]['parts'][0]['text'];

            return str_contains($prompt, 'Oak Roast — ₹500')
                && ! str_contains($prompt, 'Unreviewed Blend');
        });
    }

    public function test_section_regeneration_job_updates_existing_editor_content(): void
    {
        config()->set('services.gemini.key', 'test-key');
        config()->set('services.gemini.model', 'test-model');

        $business = User::factory()->create()->businesses()->create([
            'name' => 'Regeneration Test',
            'slug' => 'regeneration-test',
        ]);
        $source = $business->sources()->create(['type' => 'official_website', 'status' => 'extracted']);
        $business->facts()->create([
            'business_source_id' => $source->id,
            'field' => 'business_name',
            'value' => 'Regeneration Test',
            'status' => 'verified',
        ]);
        $site = $business->sites()->create(['slug' => 'regeneration-test-site', 'status' => 'draft']);
        $section = $site->sections()->create([
            'key' => 'hero',
            'position' => 1,
            'content' => ['title' => 'Old title', 'body' => 'Old copy.'],
            'is_user_edited' => true,
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [[
                        'text' => json_encode([
                            'sections' => [[
                                'key' => 'hero',
                                'title' => 'Generated title',
                                'body' => 'Regenerated evidence copy.',
                                'cta' => 'Explore verified details',
                                'layout' => 'split',
                                'fact_refs' => ['business_name'],
                            ]],
                        ]),
                    ]]],
                ]],
            ]),
        ]);

        (new RegenerateWebsiteSection($section->id))->handle(app(GeminiWebsiteService::class));

        $section->refresh();
        $this->assertSame('Regeneration Test', data_get($section->content, 'title'));
        $this->assertSame('Regenerated evidence copy.', data_get($section->content, 'body'));
        $this->assertFalse($section->is_user_edited);
    }
}
