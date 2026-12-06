<?php

namespace Tests\Feature;

use Database\Seeders\DemoBusinessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSitesTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_sites_are_published_and_public(): void
    {
        $this->seed(DemoBusinessSeeder::class);

        $this->get('/p/blue-tokai-demo')->assertOk()->assertSee('Blue Tokai Coffee Roasters');
        $this->get('/p/theobroma-demo')->assertOk()->assertSee('Theobroma');
    }
}
