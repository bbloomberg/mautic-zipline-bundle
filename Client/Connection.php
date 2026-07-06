<?php

declare(strict_types=1);

namespace MauticPlugin\MauticZiplineBundle\Client;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use MauticPlugin\MauticZiplineBundle\Integration\Config;

class Connection
{
    private Client $client;

    private Config $config;

    public function __construct(Config $config)
    {
        $this->config = $config;
    }

    public function getClient(): Client
    {
        if (!isset($this->client)) {
            $this->client = new Client([
                'base_uri' => $this->config->getInstanceUrl().'/',
                'headers'  => [
                    // Zipline expects the raw token in the Authorization header (no "Bearer " prefix).
                    'Authorization' => $this->config->getAccessToken(),
                    'Content-Type'  => 'application/json',
                ],
            ]);
        }

        return $this->client;
    }

    /**
     * @throws GuzzleException
     */
    public function shortenUrl(string $url): \Psr\Http\Message\ResponseInterface
    {
        return $this->getClient()->post('api/user/urls', [
            'json' => [
                'destination' => $url,
            ],
        ]);
    }

    public function isValidToken(): bool
    {
        try {
            $response = $this->getClient()->get('api/user');

            return 200 === $response->getStatusCode();
        } catch (\Exception|GuzzleException $e) {
            return false;
        }
    }

    public function isEnabled(): bool
    {
        return $this->config->isPublished() && $this->config->isConfigured();
    }
}
