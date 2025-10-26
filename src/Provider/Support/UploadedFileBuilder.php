<?php

declare(strict_types=1);

namespace CodingTask\Download\Provider\Support;

use CodingTask\Download\Exception\ProviderException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Contracts\HttpClient\ResponseInterface;

class UploadedFileBuilder
{
    public function __construct(
        private readonly FilenameResolver $filenameResolver,
        private readonly ResponseMetadataExtractor $metadataExtractor
    ) {
    }

    public function build(string $tempFile, ResponseInterface $response, string $originalUrl, string $providerName): UploadedFile
    {
        $originalName = $this->filenameResolver->resolve($response, $originalUrl);
        $mimeType = $this->metadataExtractor->extractMimeType($response);
        $fileSize = @filesize($tempFile);

        if ($fileSize === false) {
            throw ProviderException::fileSizeFailed($providerName, $originalUrl, $tempFile);
        }

        return new UploadedFile(
            $tempFile,
            $originalName,
            $mimeType,
            null,
            true
        );
    }
}
