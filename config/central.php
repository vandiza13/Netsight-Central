<?php

return [
    'name' => env('CENTRAL_NAME', 'Central Vandiza'),
    'default_product' => env('CENTRAL_DEFAULT_PRODUCT', 'netsight'),
    'private_key' => env('LICENSE_PRIVATE_KEY'),
    'private_key_path' => env('LICENSE_PRIVATE_KEY_PATH', storage_path('keys/private.key')),
];
