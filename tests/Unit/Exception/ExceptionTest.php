<?php

declare(strict_types=1);

namespace CodingTask\Download\Tests\Unit\Exception;

use CodingTask\Download\Exception\NetworkException;
use CodingTask\Download\Exception\ProviderException;
use CodingTask\Download\Exception\UnsupportedUrlException;
use PHPUnit\Framework\TestCase;

class ExceptionTest extends TestCase
{
    public function testProviderExceptionDownloadFailed(): void
    {
        $exception = ProviderException::downloadFailed('google_drive', 'https://example.com', 'Network timeout');

        $this->assertInstanceOf(ProviderException::class, $exception);
        $this->assertStringContainsString('google_drive', $exception->getMessage());
        $this->assertStringContainsString('https://example.com', $exception->getMessage());
        $this->assertStringContainsString('Network timeout', $exception->getMessage());
    }

    public function testProviderExceptionInvalidUrl(): void
    {
        $exception = ProviderException::invalidUrl('onedrive', 'https://invalid.com');

        $this->assertInstanceOf(ProviderException::class, $exception);
        $this->assertStringContainsString('onedrive', $exception->getMessage());
        $this->assertStringContainsString('https://invalid.com', $exception->getMessage());
    }

    public function testProviderExceptionInvalidUrlWithReason(): void
    {
        $exception = ProviderException::invalidUrl('google_drive', 'https://drive.google.com/folders/123', 'Folders not supported');

        $this->assertInstanceOf(ProviderException::class, $exception);
        $this->assertStringContainsString('Folders not supported', $exception->getMessage());
    }

    public function testNetworkExceptionFromThrowable(): void
    {
        $original = new \RuntimeException('Connection refused', 500);
        $exception = NetworkException::fromThrowable($original, 'https://example.com');

        $this->assertInstanceOf(NetworkException::class, $exception);
        $this->assertStringContainsString('https://example.com', $exception->getMessage());
        $this->assertStringContainsString('Connection refused', $exception->getMessage());
        $this->assertSame($original, $exception->getPrevious());
        $this->assertSame(500, $exception->getCode());
    }

    public function testNetworkExceptionInvalidHttpResponse(): void
    {
        $exception = NetworkException::invalidHttpResponse(404, 'https://example.com/file.pdf');

        $this->assertInstanceOf(NetworkException::class, $exception);
        $this->assertStringContainsString('404', $exception->getMessage());
        $this->assertStringContainsString('https://example.com/file.pdf', $exception->getMessage());
    }

    public function testUnsupportedUrlException(): void
    {
        $exception = UnsupportedUrlException::create('ftp://example.com/file');

        $this->assertInstanceOf(UnsupportedUrlException::class, $exception);
        $this->assertStringContainsString('ftp://example.com/file', $exception->getMessage());
    }
}
