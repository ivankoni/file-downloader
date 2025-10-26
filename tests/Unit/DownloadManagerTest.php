<?php

declare(strict_types=1);

namespace CodingTask\Download\Tests\Unit;

use CodingTask\Download\Contract\ProviderInterface;
use CodingTask\Download\DownloadManager;
use CodingTask\Download\Exception\UnsupportedUrlException;
use CodingTask\Download\Factory\ProviderFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class DownloadManagerTest extends TestCase
{
    private ProviderFactory $providerFactory;
    private DownloadManager $manager;

    protected function setUp(): void
    {
        $this->providerFactory = $this->createMock(ProviderFactory::class);
        $this->manager = new DownloadManager($this->providerFactory);
    }

    public function testDownloadDelegatesToProvider(): void
    {
        $provider = $this->createMock(ProviderInterface::class);
        $uploadedFile = $this->createMock(UploadedFile::class);

        $this->providerFactory
            ->method('getProvider')
            ->with('https://example.com/file.pdf')
            ->willReturn($provider);

        $provider
            ->expects($this->once())
            ->method('download')
            ->with('https://example.com/file.pdf')
            ->willReturn($uploadedFile);

        $result = $this->manager->download('https://example.com/file.pdf');

        $this->assertSame($uploadedFile, $result);
    }

    public function testDownloadThrowsOnUnsupportedUrl(): void
    {
        $this->providerFactory
            ->method('getProvider')
            ->willThrowException(UnsupportedUrlException::create('https://unsupported.com/file'));

        $this->expectException(UnsupportedUrlException::class);

        $this->manager->download('https://unsupported.com/file');
    }

    public function testSupportsReturnsTrueForSupportedUrl(): void
    {
        $provider = $this->createMock(ProviderInterface::class);

        $this->providerFactory
            ->method('getProvider')
            ->with('https://example.com/file.pdf')
            ->willReturn($provider);

        $result = $this->manager->supports('https://example.com/file.pdf');

        $this->assertTrue($result);
    }

    public function testSupportsReturnsFalseForUnsupportedUrl(): void
    {
        $this->providerFactory
            ->method('getProvider')
            ->willThrowException(UnsupportedUrlException::create('https://unsupported.com/file'));

        $result = $this->manager->supports('https://unsupported.com/file');

        $this->assertFalse($result);
    }

    public function testSupportsCatchesAllExceptions(): void
    {
        $this->providerFactory
            ->method('getProvider')
            ->willThrowException(new \RuntimeException('Unexpected error'));

        $result = $this->manager->supports('https://example.com/file');

        $this->assertFalse($result);
    }
}
