<?php

declare(strict_types=1);

namespace CodingTask\Download\Tests\Unit\Provider;

use CodingTask\Download\Provider\DirectUrlProvider;
use CodingTask\Download\Provider\Support\ProviderSupportFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class DirectUrlProviderTest extends TestCase
{
    private HttpClientInterface $httpClient;
    private DirectUrlProvider $provider;

    protected function setUp(): void
    {
        $this->httpClient = $this->createMock(HttpClientInterface::class);
        $factory = $this->createMock(ProviderSupportFactory::class);
        $this->provider = new DirectUrlProvider($this->httpClient, null, $factory);
    }

    public function testSupportsHttpUrl(): void
    {
        $this->assertTrue($this->provider->supports('http://example.com/file.pdf'));
    }

    public function testSupportsHttpsUrl(): void
    {
        $this->assertTrue($this->provider->supports('https://example.com/file.pdf'));
    }

    public function testDoesNotSupportFtpUrl(): void
    {
        $this->assertFalse($this->provider->supports('ftp://example.com/file.pdf'));
    }

    public function testDoesNotSupportInvalidUrl(): void
    {
        $this->assertFalse($this->provider->supports('not-a-url'));
    }

    public function testDoesNotSupportFileUrl(): void
    {
        $this->assertFalse($this->provider->supports('file:///path/to/file.pdf'));
    }

    public function testGetName(): void
    {
        $this->assertSame('direct_url', $this->provider->getName());
    }

    public function testGetPriority(): void
    {
        $this->assertSame(0, $this->provider->getPriority());
    }

    public function testSupportsHttpWithPort(): void
    {
        $this->assertTrue($this->provider->supports('http://example.com:8080/file.pdf'));
    }

    public function testSupportsHttpsWithQueryString(): void
    {
        $this->assertTrue($this->provider->supports('https://example.com/file.pdf?download=1'));
    }
}
