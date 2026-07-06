<?php

return [
    'name'        => 'MauticZiplineBundle',
    'description' => 'Zipline URL shortener bundle for Mautic.',
    'version'     => '1.0',
    'author'      => 'bbloomberg',
    'services'    => [
        'others' => [
            'mautic.shortener.zipline' => [
                'class'     => \MauticPlugin\MauticZiplineBundle\Shortener\ZiplineService::class,
                'arguments' => [
                    'mautic.zipline.connection',
                    'monolog.logger.mautic',
                ],
                'tags'      => [
                    'mautic.shortener.service',
                ],
            ],
            'mautic.zipline.config' => [
                'class'     => \MauticPlugin\MauticZiplineBundle\Integration\Config::class,
                'arguments' => [
                    'mautic.integrations.helper',
                ],
            ],
            'mautic.zipline.connection' => [
                'class'     => \MauticPlugin\MauticZiplineBundle\Client\Connection::class,
                'arguments' => [
                    'mautic.zipline.config',
                ],
            ],
        ],
        'integrations' => [
            // Basic definitions with name, display name and icon
            'mautic.integration.ziplinebundle' => [
                'class' => \MauticPlugin\MauticZiplineBundle\Integration\ZiplineBundleIntegration::class,
                'tags'  => [
                    'mautic.integration',
                    'mautic.basic_integration',
                ],
            ],
            // Provides the form types to use for the configuration UI
            'ziplinebundle.integration.configuration' => [
                'class'     => \MauticPlugin\MauticZiplineBundle\Integration\Support\ConfigSupport::class,
                'tags'      => [
                    'mautic.config_integration',
                ],
            ],
        ],
        'validators' => [
            'ziplinebundle.validator.connection_validator' => [
                'class'     => \MauticPlugin\MauticZiplineBundle\Validator\Constraints\ConnectionValidator::class,
                'arguments' => [
                    'mautic.zipline.connection',
                    'translator',
                ],
                'tags' => [
                    'name' => 'validator.constraint_validator',
                ],
            ],
        ],
    ],
];
