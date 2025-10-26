<?php

declare(strict_types=1);

namespace CodingTask\Download\Provider\Support;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class ProviderSupportFactory
{
    public function createFileDownloader(
        HttpClientInterface $httpClient,
        int $maxFileSize
    ): FileDownloader {
        return new FileDownloader($httpClient, $maxFileSize);
    }

    public function createUploadedFileBuilder(): UploadedFileBuilder
    {
        $metadataExtractor = $this->createMetadataExtractor();
        $filenameResolver = $this->createFilenameResolver($metadataExtractor);
        
        return new UploadedFileBuilder($filenameResolver, $metadataExtractor);
    }

    public function createMetadataExtractor(): ResponseMetadataExtractor
    {
        return new ResponseMetadataExtractor();
    }

    private function createFilenameResolver(
        ResponseMetadataExtractor $metadataExtractor
    ): FilenameResolver {
        return new FilenameResolver($metadataExtractor);
    }
}
