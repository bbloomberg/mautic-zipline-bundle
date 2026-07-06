<?php

declare(strict_types=1);

namespace MauticPlugin\MauticZiplineBundle\Tests\Shortener;

use GuzzleHttp\Psr7\Response;
use MauticPlugin\MauticZiplineBundle\Client\Connection;
use MauticPlugin\MauticZiplineBundle\Shortener\ZiplineService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class ZiplineServiceTest extends TestCase
{
    private const LONG_URL  = 'https://example.com/a/very/long/link?with=params';
    private const SHORT_URL = 'https://zip.example.com/aB3xZ';

    private Connection&MockObject $connection;

    private LoggerInterface&MockObject $logger;

    private ZiplineService $service;

    protected function setUp(): void
    {
        $this->connection = $this->createMock(Connection::class);
        $this->logger     = $this->createMock(LoggerInterface::class);
        $this->service    = new ZiplineService($this->connection, $this->logger);
    }

    public function testShortenUrlReturnsShortLinkFromUrlField(): void
    {
        $this->connection->method('isEnabled')->willReturn(true);
        $this->connection->expects(self::once())
            ->method('shortenUrl')
            ->with(self::LONG_URL)
            ->willReturn(new Response(200, [], json_encode([
                'code'        => 'aB3xZ',
                'destination' => self::LONG_URL,
                'url'         => self::SHORT_URL,
            ])));

        self::assertSame(self::SHORT_URL, $this->service->shortenUrl(self::LONG_URL));
    }

    public function testShortenUrlReturnsOriginalWhenDisabled(): void
    {
        $this->connection->method('isEnabled')->willReturn(false);
        $this->connection->expects(self::never())->method('shortenUrl');

        self::assertSame(self::LONG_URL, $this->service->shortenUrl(self::LONG_URL));
    }

    public function testShortenUrlReturnsOriginalWhenUrlFieldMissing(): void
    {
        $this->connection->method('isEnabled')->willReturn(true);
        $this->connection->method('shortenUrl')->willReturn(
            new Response(200, [], json_encode(['error' => 'nope']))
        );

        self::assertSame(self::LONG_URL, $this->service->shortenUrl(self::LONG_URL));
    }

    public function testShortenUrlFailsOpenAndLogsOnException(): void
    {
        $this->connection->method('isEnabled')->willReturn(true);
        $this->connection->method('shortenUrl')->willThrowException(
            new \GuzzleHttp\Exception\ConnectException(
                'Connection refused',
                new \GuzzleHttp\Psr7\Request('POST', 'api/user/urls')
            )
        );
        $this->logger->expects(self::once())->method('error');

        self::assertSame(self::LONG_URL, $this->service->shortenUrl(self::LONG_URL));
    }

    public function testGetPublicName(): void
    {
        self::assertSame('Zipline', $this->service->getPublicName());
    }

    public function testIsEnabledDelegatesToConnection(): void
    {
        $this->connection->method('isEnabled')->willReturn(true);

        self::assertTrue($this->service->isEnabled());
    }
}
