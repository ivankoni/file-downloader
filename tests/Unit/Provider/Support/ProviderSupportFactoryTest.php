<?php

declare(strict_types=1);

namespace CodingTask\Download\Tests\Unit\Provider\Support;

use CodingTask\Download\Provider\Support\FileDownloader;
use CodingTask\Download\Provider\Support\ProviderSupportFactory;
use CodingTask\Download\Provider\Support\ResponseMetadataExtractor;
use CodingTask\Download\Provider\Support\UploadedFileBuilder;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class ProviderSupportFactoryTest extends TestCase
{
    private ProviderSupportFactory $factory;
    private HttpClientInterface $httpClient;

    protected function setUp(): void
    {
        $this->factory = new ProviderSupportFactory();
        $this->httpClient = $this->createMock(HttpClientInterface::class);
    }

    public function testCreateFileDownloader(): void
    {
        $downloader = $this->factory->createFileDownloader($this->httpClient, 1024 * 1024);

        $this->assertInstanceOf(FileDownloader::class, $downloader);
    }

    public function testCreateUploadedFileBuilder(): void
    {
        $builder = $this->factory->createUploadedFileBuilder();

        $this->assertInstanceOf(UploadedFileBuilder::class, $builder);
    }

    public function testCreateMetadataExtractor(): void
    {
        $extractor = $this->factory->createMetadataExtractor();

        $this->assertInstanceOf(ResponseMetadataExtractor::class, $extractor);
    }

    public function testFactoryCreatesNewInstancesEveryTime(): void
    {
        $extractor1 = $this->factory->createMetadataExtractor();
        $extractor2 = $this->factory->createMetadataExtractor();

        $this->assertNotSame($extractor1, $extractor2);
    }

    public function testCreateFileDownloaderWithDifferentSizes(): void
    {
        $downloader1 = $this->factory->createFileDownloader($this->httpClient, 1024);
        $downloader2 = $this->factory->createFileDownloader($this->httpClient, 2048);

        $this->assertInstanceOf(FileDownloader::class, $downloader1);
        $this->assertInstanceOf(FileDownloader::class, $downloader2);
        $this->assertNotSame($downloader1, $downloader2);
    }
}
