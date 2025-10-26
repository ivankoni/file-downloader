<?php

declare(strict_types=1);

namespace CodingTask\Download\Provider\Support;

use Symfony\Component\Mime\MimeTypes;
use Symfony\Contracts\HttpClient\ResponseInterface;

class ResponseMetadataExtractor
{
    public function extractMimeType(ResponseInterface $response): ?string
    {
        $headers = $response->getHeaders();

        if (!isset($headers['content-type'][0])) {
            return null;
        }

        $contentType = $headers['content-type'][0];
        $parts = explode(';', $contentType);
        $mimeType = trim($parts[0]);

        if (empty($mimeType) || $mimeType === 'application/octet-stream') {
            return null;
        }

        return $mimeType;
    }

    public function getExtensionFromMimeType(?string $mimeType): ?string
    {
        if ($mimeType === null) {
            return null;
        }

        $mimeTypes = new MimeTypes();
        $extensions = $mimeTypes->getExtensions($mimeType);

        return $extensions[0] ?? null;
    }
}
