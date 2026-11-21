<?php

/**
 * Public price switches (2026-11-21: the owner published the official cabin fares).
 *
 * Every reader already called config('frontend.showPublicPrices', false), but this file did not exist, so prices
 * stayed hidden whatever the .env said.
 *  - showPublicPrices: cabin fares (cabin pages, itinerary/cruise "from" prices, booking widget).
 *  - showPublicServicePrices: optional (paid) service prices. Separate because those rows still hold test values.
 */
return [
    'showPublicPrices' => (bool) env('FRONTEND_SHOW_PUBLIC_PRICES', false),
    'showPublicServicePrices' => (bool) env('FRONTEND_SHOW_PUBLIC_SERVICE_PRICES', false),
];
