<?php

declare(strict_types=1);

namespace CodingTask\Download\Provider\Support;

use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Contracts\HttpClient\ResponseInterface;

class FilenameResolver
{
    public function __construct(
        private readonly ResponseMetadataExtractor $metadataExtractor
    ) {
    }

    public function resolve(ResponseInterface $response, string $url): string
    {
        $filename = $this->extractFromContentDisposition($response);
        if ($filename !== null) {
            return $filename;
        }

        $filename = $this->extractFromUrl($url, $response);
        if ($filename !== null) {
            return $filename;
        }

        return $this->generateFallback($response);
    }

    private function extractFromContentDisposition(ResponseInterface $response): ?string
    {
        $headers = $response->getHeaders();

        if (!isset($headers['content-disposition'][0])) {
            return null;
        }

        $parts = HeaderUtils::split($headers['content-disposition'][0], ';=');
        foreach ($parts as $part) {
            if (count($part) === 2 && $part[0] === 'filename') {
                $filename = HeaderUtils::unquote($part[1]);
                if ($filename !== '') {
                    return basename($filename);
                }
            }
        }

        return null;
    }

    private function extractFromUrl(string $url, ResponseInterface $response): ?string
    {
        $path = parse_url($url, PHP_URL_PATH);
        if ($path === null || $path === '' || $path === '/') {
            return null;
        }

        $filename = basename($path);
        if (empty($filename) || $filename === '/') {
            return null;
        }

        if (pathinfo($filename, PATHINFO_EXTENSION) === '') {
            $mimeType = $this->metadataExtractor->extractMimeType($response);
            $extension = $this->metadataExtractor->getExtensionFromMimeType($mimeType);
            return 'download_' . time() . ($extension ? '.' . $extension : '');
        }

        return $filename;
    }

    private function generateFallback(ResponseInterface $response): string
    {
        $mimeType = $this->metadataExtractor->extractMimeType($response);
        $extension = $this->metadataExtractor->getExtensionFromMimeType($mimeType);
        
        return 'download_' . time() . ($extension ? '.' . $extension : '');
    }
}
