<?php

declare(strict_types=1);

namespace CodingTask\Download\Provider\Support;

use CodingTask\Download\Exception\ProviderException;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

class FileDownloader
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly int $maxFileSize
    ) {
    }

    public function createTempFile(): string
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'download_');

        if ($tempFile === false) {
            throw ProviderException::tempFileCreationFailed();
        }

        return $tempFile;
    }

    public function streamResponseToFile(ResponseInterface $response, string $tempFile, string $providerName, string $originalUrl): void
    {
        $fileHandle = @fopen($tempFile, 'wb');

        if ($fileHandle === false) {
            throw ProviderException::fileOpenFailed($providerName, $originalUrl, $tempFile);
        }

        try {
            $downloadedBytes = 0;

            foreach ($this->httpClient->stream($response) as $chunk) {
                $content = $chunk->getContent();
                $downloadedBytes += strlen($content);

                if ($downloadedBytes > $this->maxFileSize) {
                    throw ProviderException::downloadFailed(
                        $providerName,
                        $originalUrl,
                        sprintf('File size exceeds maximum allowed size (%d bytes)', $this->maxFileSize)
                    );
                }

                fwrite($fileHandle, $content);
            }
        } finally {
            fclose($fileHandle);
        }
    }

    public function cleanupTempFile(string $tempFile): void
    {
        if (file_exists($tempFile)) {
            @unlink($tempFile);
        }
    }
}
