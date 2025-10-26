<?php

declare(strict_types=1);

namespace CodingTask\Download\Tests\Unit\Provider\Support;

use CodingTask\Download\Exception\ProviderException;
use CodingTask\Download\Provider\Support\FileDownloader;
use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\HttpClient\ChunkInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

class FileDownloaderTest extends TestCase
{
    private HttpClientInterface $httpClient;
    private FileDownloader $downloader;

    protected function setUp(): void
    {
        $this->httpClient = $this->createMock(HttpClientInterface::class);
        $this->downloader = new FileDownloader($this->httpClient, 1024 * 1024);
    }

    public function testCreateTempFile(): void
    {
        $tempFile = $this->downloader->createTempFile();

        $this->assertFileExists($tempFile);
        $this->assertStringStartsWith(realpath(sys_get_temp_dir()), realpath($tempFile));

        @unlink($tempFile);
    }

    public function testStreamResponseToFile(): void
    {
        $response = $this->createMock(ResponseInterface::class);
        $chunk1 = $this->createMock(ChunkInterface::class);
        $chunk2 = $this->createMock(ChunkInterface::class);

        $chunk1->method('getContent')->willReturn('Hello ');
        $chunk2->method('getContent')->willReturn('World');

        $stream = $this->createMock(\Symfony\Contracts\HttpClient\ResponseStreamInterface::class);
        $stream->method('valid')->willReturnOnConsecutiveCalls(true, true, false);
        $stream->method('current')->willReturnOnConsecutiveCalls($chunk1, $chunk2);

        $this->httpClient->method('stream')->willReturn($stream);

        $tempFile = tempnam(sys_get_temp_dir(), 'test_');

        $this->downloader->streamResponseToFile($response, $tempFile, 'test_provider', 'http://test.com');

        $this->assertFileExists($tempFile);
        $this->assertSame('Hello World', file_get_contents($tempFile));

        @unlink($tempFile);
    }

    public function testStreamResponseToFileThrowsOnSizeExceeded(): void
    {
        $response = $this->createMock(ResponseInterface::class);
        $chunk = $this->createMock(ChunkInterface::class);

        $chunk->method('getContent')->willReturn(str_repeat('x', 2 * 1024 * 1024));

        $stream = $this->createMock(\Symfony\Contracts\HttpClient\ResponseStreamInterface::class);
        $stream->method('valid')->willReturnOnConsecutiveCalls(true, false);
        $stream->method('current')->willReturn($chunk);

        $this->httpClient->method('stream')->willReturn($stream);

        $tempFile = tempnam(sys_get_temp_dir(), 'test_');

        $this->expectException(ProviderException::class);
        $this->expectExceptionMessage('File size exceeds maximum allowed size');

        try {
            $this->downloader->streamResponseToFile($response, $tempFile, 'test_provider', 'http://test.com');
        } finally {
            @unlink($tempFile);
        }
    }

    public function testStreamResponseToFileThrowsOnWriteFailure(): void
    {
        $response = $this->createMock(ResponseInterface::class);

        $vfs = vfsStream::setup('root', 0444);
        $invalidPath = vfsStream::url('root/invalid/path/file.tmp');

        $this->expectException(ProviderException::class);
        $this->expectExceptionMessage('failed to open file');

        $this->downloader->streamResponseToFile($response, $invalidPath, 'test_provider', 'http://test.com');
    }

    public function testCleanupTempFile(): void
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'test_');
        file_put_contents($tempFile, 'test content');

        $this->assertFileExists($tempFile);

        $this->downloader->cleanupTempFile($tempFile);

        $this->assertFileDoesNotExist($tempFile);
    }

    public function testCleanupNonExistentFile(): void
    {
        $this->downloader->cleanupTempFile('/non/existent/file.tmp');

        $this->assertTrue(true);
    }
}
