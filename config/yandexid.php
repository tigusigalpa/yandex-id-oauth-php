<?php
return [
    'client_id' => env('YANDEX_ID_CLIENT_ID', ''),
    'client_secret' => env('YANDEX_ID_CLIENT_SECRET', ''),
    'redirect_uri' => env('YANDEX_ID_REDIRECT_URI', null),
    'scope' => env('YANDEX_ID_SCOPE', ''),
    'force_confirm' => env('YANDEX_ID_FORCE_CONFIRM', false),
    'auth_base' => env('YANDEX_ID_AUTH_BASE', 'https://oauth.yandex.ru'),
    'user_info_endpoint' => env('YANDEX_ID_USER_INFO_ENDPOINT', 'https://login.yandex.ru/info'),
    'user_info_auth' => env('YANDEX_ID_USER_INFO_AUTH', 'OAuth')
];