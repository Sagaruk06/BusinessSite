<?php

namespace Tests\Feature;

use App\Jobs\ExtractBusinessFile;
use App\Models\User;
use App\Services\BusinessFactReviewService;
use App\Services\ResearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser;
use Tests\TestCase;

class BusinessEvidenceWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_conflicting_facts_are_flagged_and_owner_clarification_stays_a_candidate(): void
    {
        $user = User::factory()->create();
        $business = $user->businesses()->create(['name' => 'Conflict Test', 'slug' => 'conflict-test']);
        $source = $business->sources()->create(['type' => 'official_website', 'status' => 'extracted']);
        $upload = $business->sources()->create(['type' => 'upload_pdf', 'status' => 'extracted']);
        $verifiedName = $business->facts()->create([
            'business_source_id' => $source->id,
            'field' => 'business_name',
            'value' => 'Conflict Test',
            'status' => 'verified',
        ]);
        $verifiedCity = $business->facts()->create([
            'business_source_id' => $source->id,
            'field' => 'city',
            'value' => 'Austin',
            'status' => 'verified',
        ]);
        $candidateCity = $business->facts()->create([
            'business_source_id' => $upload->id,
            'field' => 'city',
            'value' => 'Dallas',
            'status' => 'candidate',
        ]);
        $business->facts()->create([
            'business_source_id' => $source->id,
            'field' => 'product_name',
            'value' => 'House Blend',
            'status' => 'candidate',
        ]);
        $business->facts()->create([
            'business_source_id' => $source->id,
            'field' => 'product_name',
            'value' => 'Espresso',
            'status' => 'candidate',
        ]);

        $conflicts = app(BusinessFactReviewService::class)->conflicts($business->facts()->get());
        $this->assertSame(['city'], $conflicts->keys()->all());

        $this->actingAs($user)
            ->get(route('businesses.research.page', $business))
            ->assertOk()
            ->assertSee('Conflicting values require clarification.')
            ->assertSee('Do not approve it until the business owner has clarified');

        $this->post(route('businesses.generate', $business))
            ->assertRedirect(route('businesses.research.page', $business))
            ->assertSessionHasErrors('generation');

        $this->post(route('businesses.facts.clarify', $business), [
            'conflict_key' => 'city',
            'clarification' => 'Portland',
        ])->assertRedirect();

        $clarification = $business->facts()->where('value', 'Portland')->firstOrFail();
        $this->assertSame('candidate', $clarification->status);
        $this->assertSame('owner_clarification', $clarification->source->type);

        $this->patch(route('businesses.facts.review', [$business, $candidateCity]), ['status' => 'verified'])
            ->assertSessionHasErrors('fact');
        $this->patch(route('businesses.facts.review', [$business, $candidateCity]), ['status' => 'rejected'])
            ->assertRedirect();
        $this->patch(route('businesses.facts.review', [$business, $verifiedCity]), ['status' => 'rejected'])
            ->assertRedirect();
        $this->patch(route('businesses.facts.review', [$business, $clarification]), ['status' => 'verified'])
            ->assertRedirect();

        $this->assertDatabaseHas('business_facts', ['id' => $verifiedName->id, 'status' => 'verified']);
        $this->assertDatabaseHas('business_facts', ['id' => $candidateCity->id, 'status' => 'rejected']);
        $this->assertDatabaseHas('business_facts', ['id' => $verifiedCity->id, 'status' => 'rejected']);
        $this->assertDatabaseHas('business_facts', ['id' => $clarification->id, 'status' => 'verified']);
    }

    public function test_image_upload_is_recorded_as_submitted_evidence(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('businesses.store'), [
                'name' => 'Image Evidence Test',
                'uploads' => [UploadedFile::fake()->image('logo.png')],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('business_sources', ['type' => 'upload_image', 'status' => 'submitted']);
        $this->assertDatabaseHas('business_files', ['original_name' => 'logo.png', 'kind' => 'photo']);
        $business = $user->businesses()->firstOrFail();
        $this->actingAs($user)
            ->get(route('businesses.show', $business))
            ->assertOk()
            ->assertSee('OCR is not configured');
    }

    public function test_visual_category_is_stored_as_a_design_preference(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('businesses.store'), [
                'name' => 'Category Test Cafe',
                'category' => 'coffee_shop',
            ])
            ->assertRedirect();

        $business = $user->businesses()->firstOrFail();
        $this->assertSame('coffee_shop', $business->profile['category']);
        $this->assertDatabaseMissing('business_facts', ['business_id' => $business->id]);
    }

    public function test_pdf_upload_creates_reviewable_candidate_facts(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $business = $user->businesses()->create(['name' => 'Evidence Test', 'slug' => 'evidence-test']);
        $source = $business->sources()->create(['type' => 'upload_pdf', 'status' => 'pending']);
        $path = "businesses/{$business->id}/proof.pdf";
        $pdf = $this->pdfWithText('Email: qa.contact@example.test Phone: +1 555 010 2020');
        Storage::disk('local')->put($path, $pdf);
        $file = $business->files()->create([
            'business_source_id' => $source->id,
            'path' => $path,
            'disk' => 'local',
            'original_name' => 'proof.pdf',
            'mime_type' => 'application/pdf',
            'size' => strlen($pdf),
            'kind' => 'document',
        ]);

        (new ExtractBusinessFile($file->id))->handle(new Parser, app(ResearchService::class));

        $this->assertDatabaseHas('business_facts', [
            'business_id' => $business->id,
            'business_source_id' => $source->id,
            'field' => 'email',
            'value' => 'qa.contact@example.test',
            'status' => 'candidate',
        ]);
        $this->assertDatabaseHas('business_facts', [
            'business_id' => $business->id,
            'business_source_id' => $source->id,
            'field' => 'phone',
            'status' => 'candidate',
        ]);

        $this->actingAs($user)
            ->get(route('businesses.show', $business))
            ->assertOk()
            ->assertSee('proof.pdf')
            ->assertSee('qa.contact@example.test')
            ->assertSee('Verify');

        $fact = $business->facts()->where('field', 'email')->firstOrFail();
        $this->patch(route('businesses.facts.review', [$business, $fact]), ['status' => 'verified'])
            ->assertRedirect();
        $this->assertDatabaseHas('business_facts', ['id' => $fact->id, 'status' => 'verified']);
    }

    public function test_review_endpoint_only_transitions_candidate_facts(): void
    {
        $user = User::factory()->create();
        $business = $user->businesses()->create(['name' => 'Review Guard', 'slug' => 'review-guard']);
        $source = $business->sources()->create(['type' => 'official_website', 'status' => 'extracted']);
        $verifiedFact = $business->facts()->create([
            'business_source_id' => $source->id,
            'field' => 'business_name',
            'value' => 'Review Guard',
            'status' => 'verified',
        ]);
        $approveCandidate = $business->facts()->create([
            'business_source_id' => $source->id,
            'field' => 'product_name',
            'value' => 'Sourdough Loaf',
            'status' => 'candidate',
        ]);
        $rejectCandidate = $business->facts()->create([
            'business_source_id' => $source->id,
            'field' => 'product_name',
            'value' => 'Unsupported Loaf',
            'status' => 'candidate',
        ]);

        $this->actingAs($user)
            ->patch(route('businesses.facts.review', [$business, $verifiedFact]), ['status' => 'rejected'])
            ->assertStatus(409);
        $this->patch(route('businesses.facts.review', [$business, $approveCandidate]), ['status' => 'verified'])
            ->assertRedirect();
        $this->patch(route('businesses.facts.review', [$business, $approveCandidate]), ['status' => 'rejected'])
            ->assertStatus(409);
        $this->patch(route('businesses.facts.review', [$business, $rejectCandidate]), ['status' => 'rejected'])
            ->assertRedirect();
        $this->patch(route('businesses.facts.review', [$business, $rejectCandidate]), ['status' => 'verified'])
            ->assertStatus(409);

        $this->assertDatabaseHas('business_facts', ['id' => $verifiedFact->id, 'status' => 'verified']);
        $this->assertDatabaseHas('business_facts', ['id' => $approveCandidate->id, 'status' => 'verified']);
        $this->assertDatabaseHas('business_facts', ['id' => $rejectCandidate->id, 'status' => 'rejected']);
    }

    public function test_pdf_without_extractable_text_is_not_reported_as_successfully_extracted(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $business = $user->businesses()->create(['name' => 'Scanned PDF', 'slug' => 'scanned-pdf']);
        $source = $business->sources()->create(['type' => 'upload_pdf', 'status' => 'pending']);
        $path = "businesses/{$business->id}/scan.pdf";
        $pdf = $this->pdfWithText('');
        Storage::disk('local')->put($path, $pdf);
        $file = $business->files()->create([
            'business_source_id' => $source->id,
            'path' => $path,
            'disk' => 'local',
            'original_name' => 'scan.pdf',
            'mime_type' => 'application/pdf',
            'size' => strlen($pdf),
            'kind' => 'document',
        ]);

        (new ExtractBusinessFile($file->id))->handle(new Parser, app(ResearchService::class));

        $source->refresh();
        $this->assertSame('unavailable', $source->status);
        $this->assertSame('pdf-text', $source->metadata['extraction_method']);
        $this->assertStringContainsString('scanned PDFs require OCR', $source->metadata['reason']);
        $this->assertSame(0, $business->facts()->count());
    }

    public function test_research_rejects_loopback_addresses_without_making_a_request(): void
    {
        Http::fake();
        $business = User::factory()->create()->businesses()->create(['name' => 'URL Test', 'slug' => 'url-test']);

        app(ResearchService::class)->extractUrl($business, 'http://127.0.0.1/private', 'submitted_link');

        Http::assertNothingSent();
        $this->assertDatabaseHas('business_sources', [
            'business_id' => $business->id,
            'url' => 'http://127.0.0.1/private',
            'status' => 'unavailable',
        ]);
    }

    public function test_html_research_extracts_attributed_candidates_and_follows_safe_redirects(): void
    {
        $user = User::factory()->create();
        $business = $user->businesses()->create(['name' => 'Evidence Test', 'slug' => 'html-evidence-test']);
        $url = 'https://93.184.216.34/start';
        $finalUrl = 'https://93.184.216.34/menu';
        $html = <<<'HTML'
            <!doctype html>
            <html>
                <head>
                    <title>Harbor Bakehouse Menu</title>
                    <meta property="og:site_name" content="Harbor Bakehouse">
                    <meta name="description" content="A neighborhood bakery making seasonal bread.">
                    <script type="application/ld+json">
                        {"@context":"https://schema.org","@graph":[
                            {"@type":"Organization","name":"Harbor Bakehouse","contactPoint":{"@type":"ContactPoint","email":"hello@harbor.example","telephone":"+1 555 010 2020"}},
                            {"@type":"Product","name":"Cinnamon Roll","description":"A cinnamon pastry.","offers":{"price":"8.50","priceCurrency":"USD"}}
                        ]}
                    </script>
                </head>
                <body>
                    <p>Visible bakery information.</p>
                    <article class="product-card">
                        <h2 class="product-title">Sourdough Loaf</h2>
                        <p class="product-price">$12</p>
                    </article>
                    <div class="featured-items">
                        <h2 class="product-title">Cakes</h2>
                    </div>
                    <script>window.secretClaim = "not visible evidence";</script>
                </body>
            </html>
            HTML;

        Http::fake([
            '*' => Http::sequence()
                ->push('', 302, ['Location' => '/menu'])
                ->push($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']),
        ]);

        $source = app(ResearchService::class)->extractUrl($business, $url, 'submitted_link');

        $this->assertSame('extracted', $source->status);
        $this->assertSame($url, $source->url);
        $this->assertSame($finalUrl, $source->metadata['final_url']);
        $this->assertSame(1, $source->metadata['redirect_count']);
        $this->assertSame('html-dom-metadata-jsonld', $source->metadata['extraction_method']);
        $this->assertStringContainsString('Visible bakery information.', $source->extracted_text);
        $this->assertStringNotContainsString('secretClaim', $source->extracted_text);
        $this->assertDatabaseMissing('business_facts', ['business_id' => $business->id, 'field' => 'product_name', 'value' => 'Cakes']);
        Http::assertSentCount(2);

        foreach ([
            ['business_name', 'Harbor Bakehouse'],
            ['description', 'A neighborhood bakery making seasonal bread.'],
            ['email', 'hello@harbor.example'],
            ['phone', '+1 555 010 2020'],
            ['product_name', 'Sourdough Loaf'],
            ['product_price', 'Sourdough Loaf — $12'],
            ['product_name', 'Cinnamon Roll'],
            ['product_price', 'Cinnamon Roll — $ 8.50'],
        ] as [$field, $value]) {
            $fact = $business->facts()->where('field', $field)->where('value', $value)->firstOrFail();
            $this->assertSame('candidate', $fact->status);
            $this->assertSame($source->id, $fact->business_source_id);
        }

        $this->actingAs($user)
            ->get(route('businesses.show', $business))
            ->assertOk()
            ->assertSee('Evidence:')
            ->assertSee($url)
            ->assertSee('Candidate')
            ->assertSee('Verify');
    }

    public function test_blocked_html_source_records_http_status_without_creating_facts(): void
    {
        Http::fake(['*' => Http::response('Access denied', 403, ['Content-Type' => 'text/html'])]);
        $business = User::factory()->create()->businesses()->create(['name' => 'Blocked Source', 'slug' => 'blocked-source']);

        $source = app(ResearchService::class)->extractUrl($business, 'https://93.184.216.34/blocked', 'submitted_link');

        $this->assertSame('unavailable', $source->status);
        $this->assertStringContainsString('HTTP 403', $source->metadata['reason']);
        $this->assertDatabaseMissing('business_facts', ['business_id' => $business->id]);
        Http::assertSentCount(1);
    }

    public function test_unsupported_page_claims_are_not_promoted_into_business_facts(): void
    {
        Http::fake([
            '*' => Http::response(
                '<html><body><p>We are the best award-winning emergency service in every city for $50.</p></body></html>',
                200,
                ['Content-Type' => 'text/html'],
            ),
        ]);
        $business = User::factory()->create()->businesses()->create(['name' => 'Unsupported Claims', 'slug' => 'unsupported-claims']);

        $source = app(ResearchService::class)->extractUrl($business, 'https://93.184.216.34/claims', 'submitted_link');

        $this->assertSame('extracted', $source->status);
        $this->assertSame(0, $business->facts()->count());
    }

    public function test_javascript_only_source_is_reported_as_unavailable_with_a_reason(): void
    {
        Http::fake([
            '*' => Http::response('<html><body><div id="app"></div><script src="/app.js"></script></body></html>', 200, ['Content-Type' => 'text/html']),
        ]);
        $business = User::factory()->create()->businesses()->create(['name' => 'JavaScript Shell', 'slug' => 'javascript-shell']);

        $source = app(ResearchService::class)->extractUrl($business, 'https://93.184.216.34/app', 'submitted_link');

        $this->assertSame('unavailable', $source->status);
        $this->assertTrue($source->metadata['javascript_rendered']);
        $this->assertStringContainsString('JavaScript rendering is not available', $source->metadata['reason']);
    }

    public function test_research_does_not_follow_a_redirect_to_a_private_address(): void
    {
        Http::fake([
            '*' => Http::sequence()->push('', 302, ['Location' => 'http://127.0.0.1/admin']),
        ]);
        $business = User::factory()->create()->businesses()->create(['name' => 'Unsafe Redirect', 'slug' => 'unsafe-redirect']);

        $source = app(ResearchService::class)->extractUrl($business, 'https://93.184.216.34/start', 'submitted_link');

        $this->assertSame('unavailable', $source->status);
        $this->assertStringContainsString('redirect targets a private', $source->metadata['reason']);
        Http::assertSentCount(1);
    }

    public function test_another_user_cannot_access_or_publish_an_owned_site(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $business = $owner->businesses()->create(['name' => 'Private Business', 'slug' => 'private-business']);
        $site = $business->sites()->create(['slug' => 'private-business-site', 'status' => 'draft']);

        $this->actingAs($otherUser)
            ->get(route('businesses.show', $business))
            ->assertForbidden();
        $this->get(route('sites.edit', $site))->assertForbidden();
        $this->post(route('sites.publish', $site))->assertForbidden();
        $this->assertDatabaseHas('generated_sites', ['id' => $site->id, 'status' => 'draft']);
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
