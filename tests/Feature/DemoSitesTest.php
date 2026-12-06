<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoBusinessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSitesTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_introduces_the_businesssite_workflow(): void
    {
        $this->assertGuest();

        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertSee('Your Business.')
            ->assertSee('Your Website.')
            ->assertSee('Create Account')
            ->assertSee(route('login'), false)
            ->assertSee(route('register'), false)
            ->assertSee('home-hero--cinematic', false)
            ->assertSee('home-hero__environment-scene--restaurant', false)
            ->assertSee('home-hero__previews', false)
            ->assertSee('data-home-scene', false)
            ->assertSee('Restaurant')
            ->assertSee('Bakery')
            ->assertSee('Coffee Shop')
            ->assertSee('Real Estate')
            ->assertSee('Healthcare')
            ->assertSee('Portfolio')
            ->assertSee('home-template-library', false)
            ->assertSee('Explore Templates')
            ->assertSee('data-template-filter="food"', false)
            ->assertSee('data-template-preview', false)
            ->assertSee('Add Business Details')
            ->assertSee('Review Information')
            ->assertSee('Generate Website')
            ->assertSee('Publish')
            ->assertSee('PDF and image uploads')
            ->assertSee('Website research')
            ->assertSee('AI website generation')
            ->assertSee('Section editing')
            ->assertSee('Drafts and publishing')
            ->assertSee('Create Your Website')
            ->assertSee('home-inspiration', false)
            ->assertSee('home-footer__links', false)
            ->assertSee('href="#contact"', false);

        $templates = config('homepage-templates.templates');
        $this->assertCount(12, $templates);

        foreach ($templates as $template) {
            $response->assertSee($template['name']);
            $response->assertSee('data-template-group="'.$template['group'].'"', false);
        }

        $this->assertGuest();
    }

    public function test_homepage_template_login_and_registration_links_are_free_of_tracking_parameters(): void
    {
        $homepage = $this->get('/')->assertOk()->getContent();
        $templates = config('homepage-templates.templates');

        foreach ($templates as $template) {
            $this->assertStringContainsString(
                route('businesses.create', ['template' => $template['slug']]),
                $homepage,
            );
        }

        foreach ([$homepage, $this->get('/login')->assertOk()->getContent(), $this->get('/register')->assertOk()->getContent()] as $html) {
            $this->assertStringNotContainsString('chatgpt.com', strtolower($html));
            preg_match_all('/(?:href|action)="([^"]*)"/i', $html, $matches);

            foreach ($matches[1] as $encodedUrl) {
                $url = html_entity_decode($encodedUrl, ENT_QUOTES | ENT_HTML5);
                $parts = parse_url($url);
                $host = $parts['host'] ?? null;
                $internal = $host === null
                    || in_array($host, ['localhost', '127.0.0.1'], true)
                    || $host === parse_url(config('app.url'), PHP_URL_HOST);

                if (! $internal) {
                    continue;
                }

                parse_str($parts['query'] ?? '', $query);
                $trackingKeys = array_filter(array_keys($query), fn (string $key): bool => str_starts_with(strtolower($key), 'utm_'));
                $this->assertSame([], array_values($trackingKeys), "Internal URL contains a tracking parameter: {$url}");
                $this->assertStringNotContainsString('chatgpt.com', strtolower($url));
            }
        }
    }

    public function test_template_selection_prefills_a_supported_business_visual_category(): void
    {
        $user = User::factory()->create();

        foreach (config('homepage-templates.templates') as $template) {
            $this->actingAs($user)
                ->get(route('businesses.create', ['template' => $template['slug']]))
                ->assertOk()
                ->assertSee($template['name'].' direction selected.')
                ->assertSee('value="'.$template['business_category'].'" selected', false);
        }
    }

    public function test_using_a_template_still_requires_authentication(): void
    {
        $this->get(route('businesses.create', ['template' => 'coffee-shop']))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_guests_are_redirected_from_dashboard_and_business_management(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/businesses')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_authenticated_users_can_view_homepage_and_dashboard(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('Your Business.')
            ->assertSee('Your Website.');

        $this->get('/dashboard')->assertOk();
    }

    public function test_demo_sites_are_published_and_public(): void
    {
        $this->seed(DemoBusinessSeeder::class);

        $this->get('/p/blue-tokai-demo')
            ->assertOk()
            ->assertSee('Blue Tokai Coffee Roasters')
            ->assertSee('business-site--coffee_shop')
            ->assertSee('Explore verified details')
            ->assertSee('bluetokaicoffee.com')
            ->assertSee('site-illustration', false)
            ->assertDontSee('images/demos/')
            ->assertDontSee('Service details have not been independently verified.')
            ->assertDontSee('offers coffee related services');
        $this->get('/p/theobroma-demo')
            ->assertOk()
            ->assertSee('Theobroma')
            ->assertSee('business-site--bakery')
            ->assertSee('site-illustration', false)
            ->assertDontSee('images/demos/')
            ->assertSee('theobroma.in')
            ->assertDontSee('Contact details have not been independently verified.');
    }
}
