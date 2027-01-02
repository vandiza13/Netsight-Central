<?php

return [
    'trial_days' => (int) env('NETSIGHT_TRIAL_DAYS', 30),
    'trial_max_routers' => (int) env('NETSIGHT_TRIAL_MAX_ROUTERS', 5),
    'trial_rate_limit' => (int) env('NETSIGHT_TRIAL_RATE_LIMIT', 5),
    'trial_ip_rate_limit' => (int) env('NETSIGHT_TRIAL_IP_RATE_LIMIT', 20),
    'trial_whatsapp_rate_limit' => (int) env('NETSIGHT_TRIAL_WHATSAPP_RATE_LIMIT', 5),
    'validate_rate_limit' => (int) env('NETSIGHT_VALIDATE_RATE_LIMIT', 120),
    'validate_license_rate_limit' => (int) env('NETSIGHT_VALIDATE_LICENSE_RATE_LIMIT', 60),
    'install_command' => env(
        'NETSIGHT_INSTALL_COMMAND',
        'curl -sSL https://install-netsight.vandiza.com/install.sh | sudo bash -s -- "%s"'
    ),
    'private_key' => env('LICENSE_PRIVATE_KEY'),
    'private_key_path' => env('LICENSE_PRIVATE_KEY_PATH', storage_path('keys/private.key')),
];
