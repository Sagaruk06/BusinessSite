<?php

namespace Tests\Feature;

use App\Jobs\ExtractBusinessFile;
use App\Jobs\GenerateBusinessWebsite;
use App\Jobs\RegenerateWebsiteSection;
use App\Jobs\ResearchBusiness;
use App\Models\User;
use App\Services\ResearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser;
use Tests\TestCase;

class BusinessFeatureWorkflowsTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_feature_cards_link_to_authenticated_workflows(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        foreach (['uploads', 'research', 'generation', 'editing', 'publishing'] as $workflow) {
            $response->assertSee(route("workflows.{$workflow}"), false);
        }
    }

    public function test_workflow_pages_redirect_guests_to_login(): void
    {
        foreach (['uploads', 'research', 'generation', 'editing', 'publishing'] as $workflow) {
            $this->get(route("workflows.{$workflow}"))->assertRedirect(route('login'));
        }
    }

    public function test_business_workflows_only_list_the_signed_in_users_businesses(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $ownBusiness = $owner->businesses()->create(['name' => 'Owned Business', 'slug' => 'owned-business']);
        $other->businesses()->create(['name' => 'Private Business', 'slug' => 'private-business']);

        $this->actingAs($owner)
            ->get(route('workflows.uploads'))
            ->assertOk()
            ->assertSee('Owned Business')
            ->assertDontSee('Private Business');

        $this->get(route('businesses.uploads', $ownBusiness))->assertOk();
        $this->get(route('businesses.uploads', $other->businesses()->firstOrFail()))->assertForbidden();
    }

    public function test_non_owners_cannot_access_or_submit_business_workflows(): void
    {
        Queue::fake();
        $owner = User::factory()->create();
        $visitor = User::factory()->create();
        $business = $owner->businesses()->create(['name' => 'Owner Only Business', 'slug' => 'owner-only-business']);

        $this->actingAs($visitor)
            ->get(route('businesses.uploads', $business))->assertForbidden();
        $this->get(route('businesses.research.page', $business))->assertForbidden();
        $this->get(route('businesses.generation', $business))->assertForbidden();
        $this->postJson(route('businesses.uploads.store', $business), [
            'uploads' => [UploadedFile::fake()->image('intruder.png')],
        ])->assertForbidden();
        $this->post(route('businesses.research', $business))->assertForbidden();
        $this->post(route('businesses.generate', $business))->assertForbidden();

        Queue::assertNothingPushed();
        $this->assertDatabaseCount('business_files', 0);
    }

    public function test_editing_and_publishing_workflows_only_list_the_owners_sites(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $ownBusiness = $owner->businesses()->create(['name' => 'Owned Site Business', 'slug' => 'owned-site-business']);
        $ownBusiness->sites()->create(['slug' => 'owned-site', 'status' => 'draft']);
        $otherBusiness = $other->businesses()->create(['name' => 'Private Site Business', 'slug' => 'private-site-business']);
        $otherBusiness->sites()->create(['slug' => 'private-site', 'status' => 'published']);

        $this->actingAs($owner)
            ->get(route('workflows.editing'))
            ->assertOk()
            ->assertSee('Owned Site Business')
            ->assertDontSee('Private Site Business');
        $this->get(route('workflows.publishing'))
            ->assertOk()
            ->assertSee('Owned Site Business')
            ->assertDontSee('Private Site Business');
    }

    public function test_private_uploads_store_multiple_files_and_queue_pdf_extraction(): void
    {
        Storage::fake('local');
        Queue::fake();
        $user = User::factory()->create();
        $business = $user->businesses()->create(['name' => 'Upload Business', 'slug' => 'upload-business']);

        $this->actingAs($user)
            ->postJson(route('businesses.uploads.store', $business), [
                'uploads' => [
                    UploadedFile::fake()->createWithContent('prices.pdf', $this->pdfWithText('Email: qa.contact@example.test')),
                    UploadedFile::fake()->image('shop.png'),
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('redirect', route('businesses.uploads', $business));

        $this->assertDatabaseHas('business_files', ['business_id' => $business->id, 'original_name' => 'prices.pdf', 'kind' => 'document']);
        $this->assertDatabaseHas('business_files', ['business_id' => $business->id, 'original_name' => 'shop.png', 'kind' => 'photo']);
        $this->assertDatabaseHas('business_sources', ['business_id' => $business->id, 'type' => 'upload_pdf', 'status' => 'pending']);
        $this->assertDatabaseHas('business_sources', ['business_id' => $business->id, 'type' => 'upload_image', 'status' => 'submitted']);
        $this->assertCount(2, Storage::disk('local')->allFiles("businesses/{$business->id}"));
        Queue::assertPushed(ExtractBusinessFile::class, 1);

        $pdf = $business->files()->where('original_name', 'prices.pdf')->firstOrFail();
        (new ExtractBusinessFile($pdf->id))->handle(new Parser, app(ResearchService::class));
        $this->assertDatabaseHas('business_facts', [
            'business_id' => $business->id,
            'field' => 'email',
            'value' => 'qa.contact@example.test',
            'status' => 'candidate',
        ]);
        $this->assertDatabaseMissing('business_facts', [
            'business_id' => $business->id,
            'field' => 'email',
            'value' => 'qa.contact@example.test',
            'status' => 'verified',
        ]);
    }

    public function test_upload_validation_rejects_unsupported_files_without_storing_them(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $business = $user->businesses()->create(['name' => 'Validated Upload Business', 'slug' => 'validated-upload-business']);

        $this->actingAs($user)
            ->postJson(route('businesses.uploads.store', $business), [
                'uploads' => [UploadedFile::fake()->create('notes.txt', 20, 'text/plain')],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('uploads.0');

        $this->assertDatabaseCount('business_files', 0);
        $this->assertDatabaseCount('business_sources', 0);
        $this->assertSame([], Storage::disk('local')->allFiles("businesses/{$business->id}"));
    }

    public function test_research_form_saves_source_links_and_queues_real_research(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $business = $user->businesses()->create(['name' => 'Research Business', 'slug' => 'research-business']);

        $this->actingAs($user)
            ->post(route('businesses.research', $business), [
                'website_url' => 'https://example.test',
                'google_business_url' => 'https://maps.google.com/example',
                'social_links' => ['instagram' => 'https://instagram.com/example'],
            ])
            ->assertRedirect(route('businesses.research.page', $business));

        $business->refresh();
        $this->assertSame('https://example.test', $business->website_url);
        $this->assertSame('https://maps.google.com/example', $business->google_business_url);
        $this->assertSame(['instagram' => 'https://instagram.com/example'], $business->social_links);
        Queue::assertPushed(ResearchBusiness::class, fn (ResearchBusiness $job) => $job->businessId === $business->id);
    }

    public function test_generation_requires_verified_facts_and_configured_gemini_without_overwriting_published_sites(): void
    {
        Queue::fake();
        config()->set('services.gemini.key', null);
        $user = User::factory()->create();
        $business = $user->businesses()->create(['name' => 'Generation Business', 'slug' => 'generation-business']);
        $source = $business->sources()->create(['type' => 'official_website', 'status' => 'extracted']);
        $fact = $business->facts()->create([
            'business_source_id' => $source->id,
            'field' => 'business_name',
            'value' => 'Generation Business',
            'status' => 'verified',
        ]);

        $this->actingAs($user)
            ->post(route('businesses.generate', $business))
            ->assertRedirect(route('businesses.generation', $business))
            ->assertSessionHasErrors('generation');
        Queue::assertNotPushed(GenerateBusinessWebsite::class);

        config()->set('services.gemini.key', 'test-key');
        $published = $business->sites()->create(['slug' => 'generation-business', 'status' => 'published']);
        $section = $published->sections()->create([
            'key' => 'hero',
            'position' => 1,
            'content' => ['title' => 'Keep this published content'],
        ]);

        $this->post(route('businesses.generate', $business))
            ->assertRedirect(route('businesses.generation', $business))
            ->assertSessionHasErrors('generation');
        Queue::assertNotPushed(GenerateBusinessWebsite::class);
        $this->assertSame('verified', $fact->refresh()->status);
        $this->assertSame('Keep this published content', data_get($section->refresh()->content, 'title'));
        $this->assertSame('published', $published->refresh()->status);
    }

    public function test_generation_queues_only_after_configuration_and_verified_fact_checks(): void
    {
        Queue::fake();
        config()->set('services.gemini.key', 'configured-test-key');
        $user = User::factory()->create();
        $business = $user->businesses()->create(['name' => 'Ready Business', 'slug' => 'ready-business']);
        $source = $business->sources()->create(['type' => 'official_website', 'status' => 'extracted']);
        $business->facts()->create([
            'business_source_id' => $source->id,
            'field' => 'business_name',
            'value' => 'Ready Business',
            'status' => 'verified',
        ]);

        $this->actingAs($user)
            ->post(route('businesses.generate', $business))
            ->assertRedirect(route('businesses.generation', $business));

        Queue::assertPushed(GenerateBusinessWebsite::class, fn (GenerateBusinessWebsite $job) => $job->businessId === $business->id);
        $this->assertDatabaseHas('generated_sites', [
            'business_id' => $business->id,
            'slug' => $business->slug,
        ]);
        $site = $business->sites()->firstOrFail();
        $this->assertSame('queued', data_get($site->generation_metadata, 'status'));
    }

    public function test_editor_saves_one_section_and_queues_regeneration_for_only_that_section(): void
    {
        Queue::fake();
        config()->set('services.gemini.key', 'configured-test-key');
        $user = User::factory()->create();
        $business = $user->businesses()->create(['name' => 'Editor Business', 'slug' => 'editor-business']);
        $source = $business->sources()->create(['type' => 'official_website', 'status' => 'extracted']);
        $business->facts()->create([
            'business_source_id' => $source->id,
            'field' => 'business_name',
            'value' => 'Editor Business',
            'status' => 'verified',
        ]);
        $site = $business->sites()->create(['slug' => 'editor-business', 'status' => 'draft']);
        $hero = $site->sections()->create([
            'key' => 'hero',
            'position' => 1,
            'content' => ['title' => 'Original hero', 'body' => 'Original copy'],
        ]);
        $about = $site->sections()->create([
            'key' => 'about',
            'position' => 2,
            'content' => ['title' => 'Keep about', 'body' => 'Unchanged'],
        ]);

        $this->actingAs($user)
            ->patch(route('sites.sections.update', [$site, $hero]), ['title' => 'Updated hero'])
            ->assertRedirect();
        $this->assertSame('Updated hero', data_get($hero->refresh()->content, 'title'));
        $this->assertSame('Keep about', data_get($about->refresh()->content, 'title'));

        $this->post(route('sites.sections.regenerate', [$site, $hero]))->assertRedirect();
        Queue::assertPushed(RegenerateWebsiteSection::class, fn (RegenerateWebsiteSection $job) => $job->sectionId === $hero->id);
    }

    public function test_owner_can_preview_a_private_draft_but_guests_and_other_users_cannot(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $business = $owner->businesses()->create(['name' => 'Preview Business', 'slug' => 'preview-business']);
        $site = $business->sites()->create(['slug' => 'preview-business', 'status' => 'draft']);
        $site->sections()->create([
            'key' => 'hero',
            'position' => 1,
            'content' => ['title' => 'Private draft preview'],
        ]);

        $this->get(route('sites.preview', $site))->assertRedirect(route('login'));
        $this->actingAs($other)->get(route('sites.preview', $site))->assertForbidden();
        $this->actingAs($owner)->get(route('sites.preview', $site))->assertOk()->assertSee('Private preview')->assertSee('Private draft preview');
        $this->get(route('sites.public', $site))->assertNotFound();
    }

    public function test_draft_preview_images_are_private_to_the_site_owner(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $business = $owner->businesses()->create(['name' => 'Private Image Business', 'slug' => 'private-image-business']);
        $site = $business->sites()->create(['slug' => 'private-image-business', 'status' => 'draft']);
        $source = $business->sources()->create(['type' => 'upload_image', 'status' => 'submitted']);
        $image = UploadedFile::fake()->image('private.png');
        $path = $image->store("businesses/{$business->id}", 'local');
        $file = $business->files()->create([
            'business_source_id' => $source->id,
            'path' => $path,
            'disk' => 'local',
            'original_name' => 'private.png',
            'mime_type' => 'image/png',
            'size' => $image->getSize(),
            'kind' => 'photo',
        ]);

        $this->get(route('sites.preview.image', [$site, $file]))->assertRedirect(route('login'));
        $this->actingAs($other)->get(route('sites.preview.image', [$site, $file]))->assertForbidden();
        $this->actingAs($owner)->get(route('sites.preview.image', [$site, $file]))->assertOk();
        $this->get(route('sites.public.image', [$site, $file]))->assertNotFound();
    }

    private function pdfWithText(string $text): string
    {
        $escapedText = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        $stream = "BT /F1 12 Tf 20 250 Td ({$escapedText}) Tj ET";
        $objects = [
            "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
            "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
            "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 300] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>\nendobj\n",
            "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
            '5 0 obj'."\n<< /Length ".strlen($stream)." >>\nstream\n{$stream}\nendstream\nendobj\n",
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $object) {
            $offsets[] = strlen($pdf);
            $pdf .= $object;
        }

        $xrefOffset = strlen($pdf);
        $size = count($objects) + 1;
        $pdf .= "xref\n0 {$size}\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= "trailer\n<< /Size {$size} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }
}
