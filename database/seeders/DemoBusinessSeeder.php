<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\GeneratedSite;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoBusinessSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::firstOrCreate(['email' => 'demo-owner@businesssite.test'], [
            'name' => 'BusinessSite Demo Owner',
            'password' => Hash::make(str()->random(48)),
        ]);

        foreach ([
            ['name' => 'Blue Tokai Coffee Roasters', 'slug' => 'blue-tokai-demo', 'url' => 'https://bluetokaicoffee.com/'],
            ['name' => 'Theobroma', 'slug' => 'theobroma-demo', 'url' => 'https://theobroma.in/'],
        ] as $demo) {
            $business = Business::firstOrNew(['slug' => $demo['slug']]);
            $business->forceFill(['user_id' => $owner->id, 'name' => $demo['name'], 'website_url' => $demo['url']])->save();
            $source = $business->sources()->updateOrCreate(['url' => $demo['url']], [
                'type' => 'official_website', 'status' => 'submitted',
            ]);
            $business->facts()->updateOrCreate(['business_source_id' => $source->id, 'field' => 'business_name', 'value' => $demo['name']], ['status' => 'verified']);
            $site = GeneratedSite::firstOrNew(['slug' => $demo['slug']]);
            $site->forceFill(['business_id' => $business->id, 'template' => 'classic', 'status' => 'published', 'published_at' => now()])->save();
            $site->sections()->updateOrCreate(['key' => 'hero'], ['position' => 1, 'content' => ['title' => $demo['name'], 'body' => 'A source-led demonstration website.', 'cta' => $demo['url']]]);
            $site->sections()->updateOrCreate(['key' => 'evidence'], ['position' => 2, 'content' => ['title' => 'Verified information', 'body' => 'This page displays only the business name and official website source. Other details remain unknown until verified.', 'cta' => null]]);
        }
    }
}
