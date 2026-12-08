<?php

return [

    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    'allowed_methods' => ['*'],
    'allowed_origins' => [
        env('FRONTEND_URL', 'https://event-system-amber.vercel.app'),
    ],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => true,


];

//npm i -g neon@latest && neon login

//neon init -y --org-id org-jolly-mud-25879180 --project-id late-lab-31866736 --branch production --services postgres

//neon deploy