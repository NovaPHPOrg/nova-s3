<?php

declare(strict_types=1);

return [
    'config' => [
        'framework_start' => [
            'nova\\plugin\\s3\\S3Manager',
        ],
        's3' => [
            'endpoint' => '',
            'region' => 'auto',
            'access_key' => '',
            'secret_key' => '',
            'bucket' => '',
            'path_prefix' => '',
            'public_base_url' => '',
        ],
    ],
    'require' => [
        'http',
        'login',
        'tpl',
    ],
];
