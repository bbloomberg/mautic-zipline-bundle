<?php

declare(strict_types=1);

namespace MauticPlugin\MauticZiplineBundle\Tests\Integration;

use MauticPlugin\MauticZiplineBundle\Client\Connection;
use MauticPlugin\MauticZiplineBundle\Integration\Config;
use MauticPlugin\MauticZiplineBundle\Shortener\ZiplineService;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * Talks to a REAL Zipline instance using the actual Connection/ZiplineService code.
 *
 * Skipped unless ZIPLINE_URL and ZIPLINE_TOKEN are set in the environment (e.g. via a .env file).
 *
 * @group integration
 */
class LiveConnectionTest extends TestCase
{
    private Connection $connection;

    private string $instanceUrl;

    protected function setUp(): void
    {
        $url   = getenv('ZIPLINE_URL') ?: '';
        $token = getenv('ZIPLINE_TOKEN') ?: '';

        if ('' === $url || '' === $token) {
            $this->markTestSkipped('Set ZIPLINE_URL and ZIPLINE_TOKEN to run the live integration test.');
        }

        $this->instanceUrl = $url;

        // A stand-in Config that returns the env credentials, so we exercise the real
        // Connection HTTP logic without Mautic's integration/entity plumbing.
        $config = new class($url, $token) extends Config {
            public function __construct(private string $url, private string $token)
            {
            }

            public function isPublished(): bool
            {
                return true;
            }

            public function isConfigured(): bool
            {
                return true;
            }

            public function getAccessToken(): string
            {
                return $this->token;
            }

            public function getInstanceUrl(): string
            {
                return rtrim(trim($this->url), '/');
            }
        };

        $this->connection = new Connection($config);
    }

    public function testTokenIsValid(): void
    {
        self::assertTrue(
            $this->connection->isValidToken(),
            'GET /api/user did not return 200 — check the token and instance URL.'
        );
    }

    public function testShortenUrlReturnsWorkingShortLink(): void
    {
        $service = new ZiplineService($this->connection, new NullLogger());
        $longUrl = 'https://example.com/mautic-zipline-live-test?ts='.time();

        $shortUrl = $service->shortenUrl($longUrl);

        self::assertNotSame($longUrl, $shortUrl, 'Shorten failed — service returned the original URL.');
        self::assertStringStartsWith('http', $shortUrl);

        $host = (string) parse_url($this->instanceUrl, PHP_URL_HOST);
        self::assertStringContainsString($host, $shortUrl, 'Short URL is not hosted on the configured instance.');

        fwrite(STDERR, "\n  → Shortened {$longUrl}\n           to {$shortUrl}\n");
    }
}
