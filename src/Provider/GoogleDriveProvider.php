<?php

declare(strict_types=1);

namespace CodingTask\Download\Provider;

use CodingTask\Download\Exception\NetworkException;
use CodingTask\Download\Exception\ProviderException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;

class GoogleDriveProvider extends AbstractProvider
{
    private const GOOGLE_HOSTS = [
        'drive.google.com',
        'docs.google.com',
    ];
    private const FILE_ID_PATTERN = '/\/file\/d\/([a-zA-Z0-9_-]+)/';
    private const DOCS_ID_PATTERN = '/\/document\/d\/([a-zA-Z0-9_-]+)/';
    private const SHEETS_ID_PATTERN = '/\/spreadsheets\/d\/([a-zA-Z0-9_-]+)/';
    private const SLIDES_ID_PATTERN = '/\/presentation\/d\/([a-zA-Z0-9_-]+)/';
    private const OPEN_ID_PATTERN = '/[?&]id=([a-zA-Z0-9_-]+)/';

    public function supports(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);
        if ($host === null || $host === false) {
            return false;
        }

        $host = preg_replace('/^www\./', '', $host);

        if (!in_array($host, self::GOOGLE_HOSTS, true)) {
            return false;
        }

        if (str_contains($url, '/folders/')) {
            throw ProviderException::invalidUrl(
                $this->getName(),
                $url,
                'Google Drive folders are not supported. Please provide a direct file link.'
            );
        }

        return $this->extractFileId($url) !== null;
    }

    public function download(string $url): UploadedFile
    {
        if (!$this->supports($url)) {
            throw ProviderException::invalidUrl($this->getName(), $url);
        }

        $downloadUrl = $this->getDownloadUrl($url);

        try {
            $response = $this->makeHttpRequest($downloadUrl, [
                'max_redirects' => 0,
            ]);

            $statusCode = $response->getStatusCode(false);

            if ($statusCode === 302 || $statusCode === 303 || $statusCode === 307) {
                $headers = $response->getHeaders(false);
                if (isset($headers['location'][0])) {
                    $redirectUrl = $headers['location'][0];
                    $response = $this->makeHttpRequest($redirectUrl);
                }
            }

            return $this->createFileFromResponse($response, $url);
        } catch (TransportExceptionInterface $e) {
            throw NetworkException::fromThrowable($e, $downloadUrl);
        }
    }

    public function getName(): string
    {
        return 'google_drive';
    }

    public function getPriority(): int
    {
        return 200;
    }

    protected function getDownloadUrl(string $url): string
    {
        $fileId = $this->extractFileId($url);

        if ($fileId === null) {
            throw ProviderException::invalidUrl($this->getName(), $url);
        }

        if (str_contains($url, '/document/')) {
            return sprintf('https://docs.google.com/document/d/%s/export?format=pdf', $fileId);
        }

        if (str_contains($url, '/spreadsheets/')) {
            return sprintf('https://docs.google.com/spreadsheets/d/%s/export?format=xlsx', $fileId);
        }

        if (str_contains($url, '/presentation/')) {
            return sprintf('https://docs.google.com/presentation/d/%s/export/pdf', $fileId);
        }

        return sprintf('https://drive.google.com/uc?export=download&id=%s', $fileId);
    }

    private function extractFileId(string $url): ?string
    {
        if (preg_match(self::FILE_ID_PATTERN, $url, $matches)) {
            return $matches[1];
        }

        if (preg_match(self::DOCS_ID_PATTERN, $url, $matches)) {
            return $matches[1];
        }

        if (preg_match(self::SHEETS_ID_PATTERN, $url, $matches)) {
            return $matches[1];
        }

        if (preg_match(self::SLIDES_ID_PATTERN, $url, $matches)) {
            return $matches[1];
        }

        if (preg_match(self::OPEN_ID_PATTERN, $url, $matches)) {
            return $matches[1];
        }

        return null;
    }
}
