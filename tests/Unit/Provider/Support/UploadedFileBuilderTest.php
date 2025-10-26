<?php

declare(strict_types=1);

namespace CodingTask\Download\Tests\Unit\Provider\Support;

use CodingTask\Download\Exception\ProviderException;
use CodingTask\Download\Provider\Support\FilenameResolver;
use CodingTask\Download\Provider\Support\ResponseMetadataExtractor;
use CodingTask\Download\Provider\Support\UploadedFileBuilder;
use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Contracts\HttpClient\ResponseInterface;

class UploadedFileBuilderTest extends TestCase
{
    private FilenameResolver $filenameResolver;
    private ResponseMetadataExtractor $metadataExtractor;
    private UploadedFileBuilder $builder;

    protected function setUp(): void
    {
        $this->filenameResolver = $this->createMock(FilenameResolver::class);
        $this->metadataExtractor = $this->createMock(ResponseMetadataExtractor::class);
        $this->builder = new UploadedFileBuilder($this->filenameResolver, $this->metadataExtractor);
    }

    public function testBuildUploadedFile(): void
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'test_');
        file_put_contents($tempFile, 'test content');

        $response = $this->createMock(ResponseInterface::class);

        $this->filenameResolver->method('resolve')->willReturn('test-file.pdf');
        $this->metadataExtractor->method('extractMimeType')->willReturn('application/pdf');

        $uploadedFile = $this->builder->build($tempFile, $response, 'http://test.com', 'test_provider');

        $this->assertInstanceOf(UploadedFile::class, $uploadedFile);
        $this->assertSame('test-file.pdf', $uploadedFile->getClientOriginalName());
        $this->assertSame('application/pdf', $uploadedFile->getClientMimeType());
        $this->assertSame(12, $uploadedFile->getSize());

        @unlink($tempFile);
    }

    public function testBuildWithMimeType(): void
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'test_');
        file_put_contents($tempFile, 'content');

        $response = $this->createMock(ResponseInterface::class);

        $this->filenameResolver->method('resolve')->willReturn('document.pdf');
        $this->metadataExtractor->method('extractMimeType')->willReturn('application/pdf');

        $uploadedFile = $this->builder->build($tempFile, $response, 'http://test.com', 'test_provider');

        $this->assertSame('application/pdf', $uploadedFile->getClientMimeType());

        @unlink($tempFile);
    }

    public function testBuildWithoutMimeType(): void
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'test_');
        file_put_contents($tempFile, 'content');

        $response = $this->createMock(ResponseInterface::class);

        $this->filenameResolver->method('resolve')->willReturn('file.bin');
        $this->metadataExtractor->method('extractMimeType')->willReturn(null);

        $uploadedFile = $this->builder->build($tempFile, $response, 'http://test.com', 'test_provider');

        $this->assertSame('application/octet-stream', $uploadedFile->getClientMimeType());

        @unlink($tempFile);
    }

    public function testBuildUsesResolvedFilename(): void
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'test_');
        file_put_contents($tempFile, 'content');

        $response = $this->createMock(ResponseInterface::class);

        $this->filenameResolver->method('resolve')->willReturn('custom-filename.txt');
        $this->metadataExtractor->method('extractMimeType')->willReturn('text/plain');

        $uploadedFile = $this->builder->build($tempFile, $response, 'http://test.com', 'test_provider');

        $this->assertSame('custom-filename.txt', $uploadedFile->getClientOriginalName());

        @unlink($tempFile);
    }

    public function testBuildThrowsOnInvalidFileSize(): void
    {
        $response = $this->createMock(ResponseInterface::class);

        $vfs = vfsStream::setup('root');
        $nonExistentFile = vfsStream::url('root/non/existent/file');

        $this->filenameResolver->method('resolve')->willReturn('file.txt');
        $this->metadataExtractor->method('extractMimeType')->willReturn('text/plain');

        $this->expectException(ProviderException::class);
        $this->expectExceptionMessage('failed to determine file size');

        $this->builder->build($nonExistentFile, $response, 'http://test.com', 'test_provider');
    }
}
