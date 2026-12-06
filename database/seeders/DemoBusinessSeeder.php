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
            ['name' => 'Blue Tokai Coffee Roasters', 'slug' => 'blue-tokai-demo', 'url' => 'https://bluetokaicoffee.com/', 'category' => 'coffee_shop'],
            ['name' => 'Theobroma', 'slug' => 'theobroma-demo', 'url' => 'https://theobroma.in/', 'category' => 'bakery'],
        ] as $demo) {
            $business = Business::firstOrNew(['slug' => $demo['slug']]);
            $business->forceFill(['user_id' => $owner->id, 'name' => $demo['name'], 'website_url' => $demo['url']])->save();
            $business->profile = array_merge($business->profile ?? [], ['category' => $demo['category']]);
            $business->save();
            $source = $business->sources()->updateOrCreate(['url' => $demo['url']], [
                'type' => 'official_website', 'status' => 'submitted',
            ]);
            $business->facts()->updateOrCreate(['business_source_id' => $source->id, 'field' => 'business_name', 'value' => $demo['name']], ['status' => 'verified']);
            $site = GeneratedSite::firstOrNew(['slug' => $demo['slug']]);
            $site->forceFill(['business_id' => $business->id, 'template' => $demo['category'], 'status' => 'published', 'published_at' => now()])->save();
            $site->sections()->updateOrCreate(['key' => 'hero'], [
                'position' => 1,
                'content' => [
                    'title' => $demo['name'],
                    'body' => 'A considered digital introduction built from verified details.',
                    'cta' => 'Explore verified details',
                    'layout' => 'split',
                    'fact_refs' => ['business_name'],
                ],
            ]);
            $site->sections()->updateOrCreate(['key' => 'about'], [
                'position' => 2,
                'content' => [
                    'title' => 'Verified profile',
                    'body' => 'This demo includes only the verified business name. Further details are omitted until supported by reviewed evidence.',
                    'layout' => 'editorial',
                    'fact_refs' => ['business_name'],
                ],
            ]);
            foreach (['evidence', 'services', 'contact'] as $key) {
                $site->sections()->updateOrCreate(['key' => $key], [
                    'position' => 3,
                    'content' => ['title' => '', 'body' => '', 'cta' => ''],
                ]);
            }
        }
    }
}
