<?php

declare(strict_types=1);

namespace CodingTask\Download\Exception;

use Throwable;

class NetworkException extends DownloadException
{
    private ?int $httpStatusCode = null;

    public static function fromThrowable(Throwable $e, string $url): self
    {
        return new self(
            sprintf('Network error while downloading from "%s": %s', $url, $e->getMessage()),
            (int) $e->getCode(),
            $e
        );
    }

    public static function invalidHttpResponse(int $statusCode, string $url): self
    {
        $exception = new self(sprintf(
            'Invalid HTTP response (status %d) for URL: %s',
            $statusCode,
            $url
        ));
        $exception->httpStatusCode = $statusCode;
        return $exception;
    }

    public function getHttpStatusCode(): ?int
    {
        return $this->httpStatusCode;
    }
}
