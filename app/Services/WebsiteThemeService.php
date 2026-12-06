<?php

namespace App\Services;

use App\Models\Business;

class WebsiteThemeService
{
    public function category(Business $business): string
    {
        $category = data_get($business->profile, 'category', config('website-themes.default'));

        return is_string($category) && array_key_exists($category, config('website-themes.categories', []))
            ? $category
            : config('website-themes.default', 'general');
    }

    public function options(): array
    {
        return collect(config('website-themes.categories', []))
            ->mapWithKeys(fn (array $category, string $key): array => [$key => $category['label']])
            ->all();
    }

    public function sectionKeys(string $category, array $verifiedFields, bool $hasImages): array
    {
        $configuration = config("website-themes.categories.{$category}", config('website-themes.categories.general'));
        $fields = array_unique($verifiedFields);
        $keys = ['hero', 'about'];

        if (array_intersect($fields, ['product', 'product_name', 'menu_item', 'menu', 'service', 'service_name', 'offering', 'specialty'])) {
            $keys[] = $configuration['offering_section'];
        }

        if (array_intersect($fields, ['feature', 'highlight', 'award', 'certification', 'experience'])) {
            $keys[] = 'highlights';
        }

        if (array_intersect($fields, ['phone', 'email', 'address', 'street_address', 'city', 'location', 'website', 'website_url', 'opening_hours'])) {
            $keys[] = 'contact';
        }

        if ($hasImages) {
            $keys[] = 'gallery';
        }

        return array_values(array_intersect($configuration['sections'], array_unique($keys)));
    }
}
