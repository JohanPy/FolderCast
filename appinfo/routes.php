<?php

declare(strict_types=1);

return [
    'routes' => [
        [
            'name' => 'Feed#show',
            'url' => '/feed/{token}',
            'verb' => 'GET',
        ],
        [
            'name' => 'Feed#show',
            'postfix' => '.head',
            'url' => '/feed/{token}',
            'verb' => 'HEAD',
        ],
        [
            'name' => 'Feed#download',
            'url' => '/feed/{token}/audio/{fileId}',
            'verb' => 'GET',
        ],
        [
            'name' => 'Feed#download',
            'postfix' => '.head',
            'url' => '/feed/{token}/audio/{fileId}',
            'verb' => 'HEAD',
        ],
        [
            'name' => 'Feed#cover',
            'url' => '/feed/{token}/cover/{fileId}',
            'verb' => 'GET',
        ],
        [
            'name' => 'Feed#cover',
            'postfix' => '.head',
            'url' => '/feed/{token}/cover/{fileId}',
            'verb' => 'HEAD',
        ],
        [
            'name' => 'Api#index',
            'url' => '/api/feeds',
            'verb' => 'GET',
        ],
        [
            'name' => 'Api#create',
            'url' => '/api/feeds',
            'verb' => 'POST',
        ],
        [
            'name' => 'Api#update',
            'url' => '/api/feeds/{id}',
            'verb' => 'PUT',
        ],
        [
            'name' => 'Api#uploadLogo',
            'url' => '/api/feeds/{id}/logo',
            'verb' => 'POST',
        ],
        [
            'name' => 'Api#deleteLogo',
            'url' => '/api/feeds/{id}/logo',
            'verb' => 'DELETE',
        ],
        [
            'name' => 'Api#rotateToken',
            'url' => '/api/feeds/{id}/rotate-token',
            'verb' => 'POST',
        ],
        [
            'name' => 'Api#destroy',
            'url' => '/api/feeds/{id}',
            'verb' => 'DELETE',
        ],
        [
            'name' => 'Feed#logo',
            'url' => '/feed/{token}/logo',
            'verb' => 'GET',
        ],
        [
            'name' => 'Feed#logo',
            'postfix' => '.head',
            'url' => '/feed/{token}/logo',
            'verb' => 'HEAD',
        ],
    ],
];
