<?php

declare(strict_types=1);

namespace CodingTask\Download\Exception;

class ProviderException extends DownloadException
{
    public static function downloadFailed(string $provider, string $url, string $reason): self
    {
        return new self(sprintf(
            'Provider "%s" failed to download file from "%s": %s',
            $provider,
            $url,
            $reason
        ));
    }

    public static function invalidUrl(string $provider, string $url, ?string $reason = null): self
    {
        $message = sprintf(
            'Provider "%s" received invalid URL: %s',
            $provider,
            $url
        );

        if ($reason !== null) {
            $message .= ' - ' . $reason;
        }

        return new self($message);
    }

    public static function tempFileCreationFailed(): self
    {
        return new self('Failed to create temporary file');
    }

    public static function fileOpenFailed(string $provider, string $url, string $path): self
    {
        return new self(sprintf(
            'Provider "%s" failed to open file "%s" for writing while downloading from "%s"',
            $provider,
            $path,
            $url
        ));
    }

    public static function fileSizeFailed(string $provider, string $url, string $path): self
    {
        return new self(sprintf(
            'Provider "%s" failed to determine file size for "%s" while downloading from "%s"',
            $provider,
            $path,
            $url
        ));
    }
}
