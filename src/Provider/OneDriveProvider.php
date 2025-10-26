<?php

declare(strict_types=1);

namespace CodingTask\Download\Provider;

use CodingTask\Download\Exception\ProviderException;

class OneDriveProvider extends AbstractProvider
{
    private const ONEDRIVE_HOSTS = [
        '1drv.ms',
        'onedrive.live.com',
        'sharepoint.com',
    ];

    public function supports(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);
        if ($host === null || $host === false) {
            return false;
        }

        foreach (self::ONEDRIVE_HOSTS as $oneDriveHost) {
            if (str_contains($host, $oneDriveHost)) {
                return true;
            }
        }

        return false;
    }

    public function getName(): string
    {
        return 'onedrive';
    }

    public function getPriority(): int
    {
        return 200;
    }

    protected function getDownloadUrl(string $url): string
    {
        if (!$this->supports($url)) {
            throw ProviderException::invalidUrl($this->getName(), $url);
        }

        $parsedUrl = parse_url($url);
        $query = [];

        if (isset($parsedUrl['query'])) {
            parse_str($parsedUrl['query'], $query);
        }

        $query['download'] = '1';

        $newQuery = http_build_query($query);

        $downloadUrl = sprintf(
            '%s://%s%s',
            $parsedUrl['scheme'] ?? 'https',
            $parsedUrl['host'],
            $parsedUrl['path'] ?? ''
        );

        if (!empty($newQuery)) {
            $downloadUrl .= '?' . $newQuery;
        }

        return $downloadUrl;
    }
}
