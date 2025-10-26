<?php

declare(strict_types=1);

namespace CodingTask\Download\Provider;

class DirectUrlProvider extends AbstractProvider
{
    public function supports(string $url): bool
    {
        $scheme = parse_url($url, PHP_URL_SCHEME);
        return in_array($scheme, ['http', 'https'], true);
    }

    public function getName(): string
    {
        return 'direct_url';
    }

    public function getPriority(): int
    {
        return 0;
    }

    protected function getDownloadUrl(string $url): string
    {
        return $url;
    }
}
