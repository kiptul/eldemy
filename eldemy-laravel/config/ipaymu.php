<?php

return [
    'va' => env('IPAYMU_VA'),
    'api_key' => env('IPAYMU_API_KEY'),
    'is_production' => env('IPAYMU_IS_PRODUCTION', false),
    'callback_token' => env('IPAYMU_CALLBACK_TOKEN'),
];
