<?php

declare(strict_types=1);

namespace CodingTask\Download\Tests\Unit\Provider\Support;

use CodingTask\Download\Provider\Support\ResponseMetadataExtractor;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\HttpClient\ResponseInterface;

class ResponseMetadataExtractorTest extends TestCase
{
    private ResponseMetadataExtractor $extractor;

    protected function setUp(): void
    {
        $this->extractor = new ResponseMetadataExtractor();
    }

    public function testExtractMimeTypeFromContentType(): void
    {
        $response = $this->createMock(ResponseInterface::class);
        $response->method('getHeaders')->willReturn([
            'content-type' => ['application/pdf']
        ]);

        $result = $this->extractor->extractMimeType($response);

        $this->assertSame('application/pdf', $result);
    }

    public function testExtractMimeTypeReturnsNullWhenNoHeader(): void
    {
        $response = $this->createMock(ResponseInterface::class);
        $response->method('getHeaders')->willReturn([]);

        $result = $this->extractor->extractMimeType($response);

        $this->assertNull($result);
    }

    public function testExtractMimeTypeIgnoresOctetStream(): void
    {
        $response = $this->createMock(ResponseInterface::class);
        $response->method('getHeaders')->willReturn([
            'content-type' => ['application/octet-stream']
        ]);

        $result = $this->extractor->extractMimeType($response);

        $this->assertNull($result);
    }

    public function testExtractMimeTypeWithCharset(): void
    {
        $response = $this->createMock(ResponseInterface::class);
        $response->method('getHeaders')->willReturn([
            'content-type' => ['application/pdf; charset=utf-8']
        ]);

        $result = $this->extractor->extractMimeType($response);

        $this->assertSame('application/pdf', $result);
    }

    public function testExtractMimeTypeHandlesEmptyMimeType(): void
    {
        $response = $this->createMock(ResponseInterface::class);
        $response->method('getHeaders')->willReturn([
            'content-type' => ['']
        ]);

        $result = $this->extractor->extractMimeType($response);

        $this->assertNull($result);
    }

    public function testGetExtensionFromMimeType(): void
    {
        $extension = $this->extractor->getExtensionFromMimeType('application/pdf');

        $this->assertSame('pdf', $extension);
    }

    public function testGetExtensionFromMimeTypeReturnsNull(): void
    {
        $extension = $this->extractor->getExtensionFromMimeType(null);

        $this->assertNull($extension);
    }

    public function testGetExtensionReturnsFirstExtension(): void
    {
        $extension = $this->extractor->getExtensionFromMimeType('image/jpeg');

        $this->assertIsString($extension);
        $this->assertContains($extension, ['jpg', 'jpeg']);
    }

    public function testGetExtensionFromUnknownMimeType(): void
    {
        $extension = $this->extractor->getExtensionFromMimeType('application/x-unknown');

        $this->assertNull($extension);
    }
}
