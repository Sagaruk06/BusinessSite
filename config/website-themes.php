<?php

return [
    'default' => 'general',
    'cta_labels' => ['Explore verified details', 'View verified information'],
    'layouts' => ['split', 'editorial', 'cards', 'grid'],
    'categories' => [
        'coffee_shop' => [
            'label' => 'Coffee shop or cafe',
            'offering_section' => 'products',
            'sections' => ['hero', 'about', 'products', 'highlights', 'contact', 'gallery'],
        ],
        'bakery' => [
            'label' => 'Bakery',
            'offering_section' => 'products',
            'sections' => ['hero', 'about', 'products', 'highlights', 'contact', 'gallery'],
        ],
        'restaurant' => [
            'label' => 'Restaurant',
            'offering_section' => 'menu',
            'sections' => ['hero', 'about', 'menu', 'highlights', 'contact', 'gallery'],
        ],
        'technology' => [
            'label' => 'Technology or IT',
            'offering_section' => 'services',
            'sections' => ['hero', 'about', 'services', 'highlights', 'contact', 'gallery'],
        ],
        'healthcare' => [
            'label' => 'Healthcare or clinic',
            'offering_section' => 'services',
            'sections' => ['hero', 'about', 'services', 'highlights', 'contact', 'gallery'],
        ],
        'general' => [
            'label' => 'Other business',
            'offering_section' => 'services',
            'sections' => ['hero', 'about', 'services', 'highlights', 'contact', 'gallery'],
        ],
    ],
];
