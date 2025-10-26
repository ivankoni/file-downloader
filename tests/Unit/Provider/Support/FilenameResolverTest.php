<?php

declare(strict_types=1);

namespace CodingTask\Download\Tests\Unit\Provider\Support;

use CodingTask\Download\Provider\Support\FilenameResolver;
use CodingTask\Download\Provider\Support\ResponseMetadataExtractor;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\HttpClient\ResponseInterface;

class FilenameResolverTest extends TestCase
{
    private FilenameResolver $resolver;
    private ResponseMetadataExtractor $metadataExtractor;

    protected function setUp(): void
    {
        $this->metadataExtractor = $this->createMock(ResponseMetadataExtractor::class);
        $this->resolver = new FilenameResolver($this->metadataExtractor);
    }

    public function testResolveFromContentDispositionHeader(): void
    {
        $response = $this->createMock(ResponseInterface::class);
        $response->method('getHeaders')->willReturn([
            'content-disposition' => ['attachment; filename=document.pdf']
        ]);

        $filename = $this->resolver->resolve($response, 'https://example.com/file');

        $this->assertSame('document.pdf', $filename);
    }

    public function testResolveFromContentDispositionWithQuotes(): void
    {
        $response = $this->createMock(ResponseInterface::class);
        $response->method('getHeaders')->willReturn([
            'content-disposition' => ['attachment; filename="quoted-file.pdf"']
        ]);

        $filename = $this->resolver->resolve($response, 'https://example.com/file');

        $this->assertSame('quoted-file.pdf', $filename);
    }

    public function testResolveFromUrlPath(): void
    {
        $response = $this->createMock(ResponseInterface::class);
        $response->method('getHeaders')->willReturn([]);

        $filename = $this->resolver->resolve($response, 'https://example.com/path/to/document.pdf');

        $this->assertSame('document.pdf', $filename);
    }

    public function testResolveFromUrlPathAddsExtensionWhenMissing(): void
    {
        $response = $this->createMock(ResponseInterface::class);
        $response->method('getHeaders')->willReturn([]);

        $this->metadataExtractor->method('extractMimeType')->willReturn('application/pdf');
        $this->metadataExtractor->method('getExtensionFromMimeType')->willReturn('pdf');

        $filename = $this->resolver->resolve($response, 'https://example.com/document');

        $this->assertStringStartsWith('download_', $filename);
        $this->assertStringEndsWith('.pdf', $filename);
    }

    public function testResolveGeneratesFallbackFilename(): void
    {
        $response = $this->createMock(ResponseInterface::class);
        $response->method('getHeaders')->willReturn([]);

        $this->metadataExtractor->method('extractMimeType')->willReturn('application/pdf');
        $this->metadataExtractor->method('getExtensionFromMimeType')->willReturn('pdf');

        $filename = $this->resolver->resolve($response, 'https://example.com/');

        $this->assertStringStartsWith('download_', $filename);
        $this->assertStringEndsWith('.pdf', $filename);
    }

    public function testResolveIgnoresEmptyContentDisposition(): void
    {
        $response = $this->createMock(ResponseInterface::class);
        $response->method('getHeaders')->willReturn([
            'content-disposition' => ['attachment; filename=""']
        ]);

        $filename = $this->resolver->resolve($response, 'https://example.com/file.pdf');

        $this->assertSame('file.pdf', $filename);
    }

    public function testResolveHandlesUrlWithoutPath(): void
    {
        $response = $this->createMock(ResponseInterface::class);
        $response->method('getHeaders')->willReturn([]);

        $this->metadataExtractor->method('extractMimeType')->willReturn(null);
        $this->metadataExtractor->method('getExtensionFromMimeType')->willReturn(null);

        $filename = $this->resolver->resolve($response, 'https://example.com');

        $this->assertStringStartsWith('download_', $filename);
    }

    public function testResolveSanitizesBasename(): void
    {
        $response = $this->createMock(ResponseInterface::class);
        $response->method('getHeaders')->willReturn([]);

        $filename = $this->resolver->resolve($response, 'https://example.com/path/../../../file.pdf');

        $this->assertSame('file.pdf', $filename);
    }

    public function testResolveWithoutExtensionAndNoMimeType(): void
    {
        $response = $this->createMock(ResponseInterface::class);
        $response->method('getHeaders')->willReturn([]);

        $this->metadataExtractor->method('extractMimeType')->willReturn(null);
        $this->metadataExtractor->method('getExtensionFromMimeType')->willReturn(null);

        $filename = $this->resolver->resolve($response, 'https://example.com/document');

        $this->assertStringStartsWith('download_', $filename);
        $this->assertStringNotContainsString('.', $filename);
    }
}
