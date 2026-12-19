<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default / Demo Tenant Slug
    |--------------------------------------------------------------------------
    | Used as fallback on public endpoints when no X-Tenant header, ?tenant=
    | query parameter, or custom domain/subdomain is provided.
    */
    'default_slug' => env('TENANCY_DEFAULT_SLUG', 'mohanad'),

    /*
    |--------------------------------------------------------------------------
    | Central Domains
    |--------------------------------------------------------------------------
    | Domains that should NOT be treated as tenant custom domains.
    */
    'central_domains' => array_filter(explode(',', env('TENANCY_CENTRAL_DOMAINS', 'localhost,127.0.0.1'))),

    /*
    |--------------------------------------------------------------------------
    | Impersonation Token TTL (Minutes)
    |--------------------------------------------------------------------------
    */
    'impersonation_ttl_minutes' => (int) env('TENANCY_IMPERSONATION_TTL', 30),

    /*
    |--------------------------------------------------------------------------
    | Default Home Swiper Slot Cap
    |--------------------------------------------------------------------------
    | Maximum number of featured projects allowed per tenant (overridable via
    | tenants.settings['home_swiper_cap']).
    */
    'home_swiper_cap' => (int) env('TENANCY_HOME_SWIPER_CAP', 6),

    /*
    |--------------------------------------------------------------------------
    | Supported Locales
    |--------------------------------------------------------------------------
    */
    'locales' => ['en', 'ar'],
    'default_locale' => 'en',
];
