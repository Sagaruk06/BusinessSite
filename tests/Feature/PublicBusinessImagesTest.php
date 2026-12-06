<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicBusinessImagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_site_serves_only_its_own_uploaded_raster_images(): void
    {
        Storage::fake('local');
        $business = User::factory()->create()->businesses()->create([
            'name' => 'Image Test',
            'slug' => 'image-test',
        ]);
        $evidence = $business->sources()->create(['type' => 'official_website', 'status' => 'extracted']);
        $business->facts()->create([
            'business_source_id' => $evidence->id,
            'field' => 'business_name',
            'value' => 'Image Test',
            'status' => 'verified',
        ]);
        $source = $business->sources()->create(['type' => 'upload_image', 'status' => 'submitted']);
        $path = "businesses/{$business->id}/photo.png";
        Storage::disk('local')->put($path, 'test image bytes');
        $file = $business->files()->create([
            'business_source_id' => $source->id,
            'path' => $path,
            'disk' => 'local',
            'original_name' => 'photo.png',
            'mime_type' => 'image/png',
            'size' => 16,
            'kind' => 'photo',
        ]);
        $site = $business->sites()->create(['slug' => 'image-test-public', 'status' => 'published']);
        $site->sections()->create([
            'key' => 'hero',
            'position' => 1,
            'content' => ['title' => 'Image Test', 'body' => 'Published image demo.', 'fact_refs' => ['business_name']],
        ]);

        $this->get(route('sites.public', $site))
            ->assertOk()
            ->assertSee(route('sites.public.image', [$site, $file]))
            ->assertSee('Image supplied by the business');
        $this->get(route('sites.public.image', [$site, $file]))
            ->assertOk()
            ->assertHeader('content-type', 'image/png');
        $this->assertTrue(Storage::disk('local')->exists($path));

        $otherBusiness = User::factory()->create()->businesses()->create([
            'name' => 'Other Image Test',
            'slug' => 'other-image-test',
        ]);
        $otherSite = $otherBusiness->sites()->create(['slug' => 'other-image-test-public', 'status' => 'published']);
        $this->get(route('sites.public.image', [$otherSite, $file]))->assertNotFound();

        $site->update(['status' => 'draft']);
        $this->get(route('sites.public.image', [$site, $file]))->assertNotFound();
    }
}
