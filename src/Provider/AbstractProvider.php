<?php

declare(strict_types=1);

namespace CodingTask\Download\Provider;

use CodingTask\Download\Contract\ProviderInterface;
use CodingTask\Download\Exception\NetworkException;
use CodingTask\Download\Exception\ProviderException;
use CodingTask\Download\Provider\Support\FileDownloader;
use CodingTask\Download\Provider\Support\ProviderSupportFactory;
use CodingTask\Download\Provider\Support\ResponseMetadataExtractor;
use CodingTask\Download\Provider\Support\UploadedFileBuilder;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Throwable;

abstract class AbstractProvider implements ProviderInterface
{
    protected const DEFAULT_MAX_FILE_SIZE = 1073741824;

    private readonly FileDownloader $fileDownloader;
    private readonly UploadedFileBuilder $fileBuilder;
    private readonly ResponseMetadataExtractor $metadataExtractor;

    public function __construct(
        protected readonly HttpClientInterface $httpClient,
        protected readonly ?int $maxFileSize = null,
        ?ProviderSupportFactory $factory = null
    ) {
        $factory = $factory ?? new ProviderSupportFactory();
        
        $this->metadataExtractor = $factory->createMetadataExtractor();
        $this->fileDownloader = $factory->createFileDownloader(
            $this->httpClient,
            $this->getMaxFileSize()
        );
        $this->fileBuilder = $factory->createUploadedFileBuilder();
    }

    public function download(string $url): UploadedFile
    {
        if (!$this->supports($url)) {
            throw ProviderException::invalidUrl($this->getName(), $url);
        }

        $downloadUrl = $this->getDownloadUrl($url);

        try {
            $response = $this->makeHttpRequest($downloadUrl);

            return $this->createFileFromResponse($response, $url);
        } catch (TransportExceptionInterface $e) {
            throw NetworkException::fromThrowable($e, $downloadUrl);
        }
    }

    public function getPriority(): int
    {
        return 100;
    }

    protected function getMaxFileSize(): int
    {
        return $this->maxFileSize ?? self::DEFAULT_MAX_FILE_SIZE;
    }

    protected function makeHttpRequest(string $url, array $options = []): ResponseInterface
    {
        $defaultOptions = [
            'headers' => [
                'User-Agent' => 'CodingTask-Download-Library/1.0',
            ],
        ];

        $mergedOptions = array_merge($defaultOptions, $options);

        return $this->httpClient->request('GET', $url, $mergedOptions);
    }

    protected function createFileFromResponse(ResponseInterface $response, string $originalUrl): UploadedFile
    {
        $this->validateResponse($response, $originalUrl);
        $tempFile = $this->fileDownloader->createTempFile();

        try {
            $this->fileDownloader->streamResponseToFile($response, $tempFile, $this->getName(), $originalUrl);
            return $this->fileBuilder->build($tempFile, $response, $originalUrl, $this->getName());
        } catch (Throwable $e) {
            $this->fileDownloader->cleanupTempFile($tempFile);

            if ($e instanceof ProviderException || $e instanceof NetworkException) {
                throw $e;
            }

            throw ProviderException::downloadFailed(
                $this->getName(),
                $originalUrl,
                $e->getMessage()
            );
        }
    }

    protected function extractMimeType(ResponseInterface $response): ?string
    {
        return $this->metadataExtractor->extractMimeType($response);
    }

    abstract protected function getDownloadUrl(string $url): string;

    private function validateResponse(ResponseInterface $response, string $originalUrl): void
    {
        $statusCode = $response->getStatusCode();

        if ($statusCode < 200 || $statusCode >= 300) {
            throw NetworkException::invalidHttpResponse($statusCode, $originalUrl);
        }
    }
}
