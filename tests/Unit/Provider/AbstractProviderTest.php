<?php

declare(strict_types=1);

namespace CodingTask\Download\Tests\Unit\Provider;

use CodingTask\Download\Exception\NetworkException;
use CodingTask\Download\Exception\ProviderException;
use CodingTask\Download\Provider\Support\FileDownloader;
use CodingTask\Download\Provider\Support\ProviderSupportFactory;
use CodingTask\Download\Provider\Support\ResponseMetadataExtractor;
use CodingTask\Download\Provider\Support\UploadedFileBuilder;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

class AbstractProviderTest extends TestCase
{
    public function testDownloadThrowsOnUnsupportedUrl(): void
    {
        $httpClient = $this->createMock(HttpClientInterface::class);
        $factory = $this->createMock(ProviderSupportFactory::class);
        
        $provider = new class($httpClient, null, $factory) extends \CodingTask\Download\Provider\AbstractProvider {
            public function supports(string $url): bool {
                return false;
            }
            public function getName(): string {
                return 'test';
            }
            protected function getDownloadUrl(string $url): string {
                return $url;
            }
        };

        $this->expectException(ProviderException::class);
        
        $provider->download('https://unsupported.com/file');
    }

    public function testMakeHttpRequestIncludesUserAgent(): void
    {
        $httpClient = $this->createMock(HttpClientInterface::class);
        $response = $this->createMock(ResponseInterface::class);
        
        $httpClient->expects($this->once())
            ->method('request')
            ->with(
                'GET',
                'https://example.com/file',
                $this->callback(function ($options) {
                    return isset($options['headers']['User-Agent']) 
                        && $options['headers']['User-Agent'] === 'CodingTask-Download-Library/1.0';
                })
            )
            ->willReturn($response);

        $factory = $this->createMock(ProviderSupportFactory::class);
        
        $provider = new class($httpClient, null, $factory) extends \CodingTask\Download\Provider\AbstractProvider {
            public function supports(string $url): bool {
                return true;
            }
            public function getName(): string {
                return 'test';
            }
            protected function getDownloadUrl(string $url): string {
                return $url;
            }
            public function testMakeRequest(string $url): ResponseInterface {
                return $this->makeHttpRequest($url);
            }
        };

        $provider->testMakeRequest('https://example.com/file');
    }

    public function testGetMaxFileSizeUsesProvidedValue(): void
    {
        $httpClient = $this->createMock(HttpClientInterface::class);
        $factory = $this->createMock(ProviderSupportFactory::class);
        
        $provider = new class($httpClient, 5000000, $factory) extends \CodingTask\Download\Provider\AbstractProvider {
            public function supports(string $url): bool {
                return true;
            }
            public function getName(): string {
                return 'test';
            }
            protected function getDownloadUrl(string $url): string {
                return $url;
            }
            public function testGetSize(): int {
                return $this->getMaxFileSize();
            }
        };

        $this->assertSame(5000000, $provider->testGetSize());
    }

    public function testGetMaxFileSizeUsesDefaultValue(): void
    {
        $httpClient = $this->createMock(HttpClientInterface::class);
        $factory = $this->createMock(ProviderSupportFactory::class);
        
        $provider = new class($httpClient, null, $factory) extends \CodingTask\Download\Provider\AbstractProvider {
            public function supports(string $url): bool {
                return true;
            }
            public function getName(): string {
                return 'test';
            }
            protected function getDownloadUrl(string $url): string {
                return $url;
            }
            public function testGetSize(): int {
                return $this->getMaxFileSize();
            }
        };

        $this->assertSame(1073741824, $provider->testGetSize());
    }

    public function testExtractMimeTypeDelegatesToMetadataExtractor(): void
    {
        $httpClient = $this->createMock(HttpClientInterface::class);
        $metadataExtractor = $this->createMock(ResponseMetadataExtractor::class);
        $factory = $this->createMock(ProviderSupportFactory::class);
        
        $factory->method('createMetadataExtractor')->willReturn($metadataExtractor);
        
        $response = $this->createMock(ResponseInterface::class);
        
        $metadataExtractor->expects($this->once())
            ->method('extractMimeType')
            ->with($response)
            ->willReturn('application/pdf');

        $provider = new class($httpClient, null, $factory) extends \CodingTask\Download\Provider\AbstractProvider {
            public function supports(string $url): bool {
                return true;
            }
            public function getName(): string {
                return 'test';
            }
            protected function getDownloadUrl(string $url): string {
                return $url;
            }
            public function testExtract(ResponseInterface $response): ?string {
                return $this->extractMimeType($response);
            }
        };

        $result = $provider->testExtract($response);
        
        $this->assertSame('application/pdf', $result);
    }

    public function testGetPriority(): void
    {
        $httpClient = $this->createMock(HttpClientInterface::class);
        $factory = $this->createMock(ProviderSupportFactory::class);
        
        $provider = new class($httpClient, null, $factory) extends \CodingTask\Download\Provider\AbstractProvider {
            public function supports(string $url): bool {
                return true;
            }
            public function getName(): string {
                return 'test';
            }
            protected function getDownloadUrl(string $url): string {
                return $url;
            }
        };

        $this->assertSame(100, $provider->getPriority());
    }
}
