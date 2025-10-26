<?php

declare(strict_types=1);

namespace CodingTask\Download\Exception;

class UnsupportedUrlException extends DownloadException
{
    public static function create(string $url): self
    {
        return new self(sprintf('No provider found that supports URL: %s', $url));
    }
}
