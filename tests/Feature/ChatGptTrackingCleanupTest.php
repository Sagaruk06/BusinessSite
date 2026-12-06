<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatGptTrackingCleanupTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_removes_chatgpt_source_and_preserves_other_query_parameters(): void
    {
        $response = $this->get('/?utm_source=chatgpt.com&template=coffee-shop&filter=food&filter=creative');

        $this->assertSame(
            url('/').'?template=coffee-shop&filter=food&filter=creative',
            $response->headers->get('Location'),
        );
    }

    public function test_tracking_cleanup_happens_before_auth_redirects(): void
    {
        $response = $this->get('/workflows/uploads?utm_source=chatgpt.com&tab=images');

        $this->assertSame(url('/workflows/uploads').'?tab=images', $response->headers->get('Location'));
    }

    public function test_other_utm_sources_are_preserved(): void
    {
        $this->get('/?utm_source=partner&utm_medium=email&template=restaurant')
            ->assertOk();
    }
}
