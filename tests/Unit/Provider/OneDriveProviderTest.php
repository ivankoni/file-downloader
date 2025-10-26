<?php

declare(strict_types=1);

namespace CodingTask\Download\Tests\Unit\Provider;

use CodingTask\Download\Provider\OneDriveProvider;
use CodingTask\Download\Provider\Support\ProviderSupportFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class OneDriveProviderTest extends TestCase
{
    private HttpClientInterface $httpClient;
    private OneDriveProvider $provider;

    protected function setUp(): void
    {
        $this->httpClient = $this->createMock(HttpClientInterface::class);
        $factory = $this->createMock(ProviderSupportFactory::class);
        $this->provider = new OneDriveProvider($this->httpClient, null, $factory);
    }

    public function testSupports1drvMsUrl(): void
    {
        $this->assertTrue($this->provider->supports('https://1drv.ms/w/s!AjK1234567890'));
    }

    public function testSupportsOnedriveLiveUrl(): void
    {
        $this->assertTrue($this->provider->supports('https://onedrive.live.com/download?id=1234567890'));
    }

    public function testSupportsSharepointUrl(): void
    {
        $this->assertTrue($this->provider->supports('https://company.sharepoint.com/file.docx'));
    }

    public function testDoesNotSupportGoogleUrl(): void
    {
        $this->assertFalse($this->provider->supports('https://drive.google.com/file'));
    }

    public function testDoesNotSupportNonOneDriveUrl(): void
    {
        $this->assertFalse($this->provider->supports('https://example.com/file'));
    }

    public function testGetName(): void
    {
        $this->assertSame('onedrive', $this->provider->getName());
    }

    public function testGetPriority(): void
    {
        $this->assertSame(200, $this->provider->getPriority());
    }

    public function testSupportsReturnsFalseForInvalidUrl(): void
    {
        $this->assertFalse($this->provider->supports('not-a-url'));
    }

    public function testSupportsPartialHostMatch(): void
    {
        $this->assertTrue($this->provider->supports('https://subdomain.sharepoint.com/file'));
    }
}
