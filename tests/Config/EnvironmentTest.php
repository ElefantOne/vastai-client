<?php

declare(strict_types=1);

use VastAiClient\Config\Environment;
use VastAiClient\Exception\CliException;

return [
    'Environment reads values from provided globals and trims trailing slashes' => static function (): void {
        $environment = Environment::fromGlobals(
            [
                'VAST_AI_API_KEY' => 'env-api-key',
                'VAST_AI_BASE_URI' => 'https://console.example.test/api/v0///',
            ],
            [
                'VAST_AI_API_KEY' => 'server-api-key',
            ],
        );

        test_assert_same('env-api-key', $environment->apiKey());
        test_assert_same('https://console.example.test/api/v0', $environment->baseUri());
    },
    'Environment falls back to process environment variables' => static function (): void {
        $originalApiKey = getenv('VAST_AI_API_KEY');
        $originalBaseUri = getenv('VAST_AI_BASE_URI');

        putenv('VAST_AI_API_KEY=process-api-key');
        putenv('VAST_AI_BASE_URI=https://console.process.test/api/v0/');

        try {
            $environment = Environment::fromGlobals([], []);

            test_assert_same('process-api-key', $environment->apiKey());
            test_assert_same('https://console.process.test/api/v0', $environment->baseUri());
        } finally {
            $originalApiKey === false ? putenv('VAST_AI_API_KEY') : putenv('VAST_AI_API_KEY=' . $originalApiKey);
            $originalBaseUri === false ? putenv('VAST_AI_BASE_URI') : putenv('VAST_AI_BASE_URI=' . $originalBaseUri);
        }
    },
    'Environment throws when the API key is missing' => static function (): void {
        $environment = Environment::fromGlobals([], []);

        test_assert_throws(
            CliException::class,
            static fn (): string => $environment->apiKey(),
            'VAST_AI_API_KEY must be set in the environment.',
        );
    },
];
