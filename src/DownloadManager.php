<?php

declare(strict_types=1);

namespace CodingTask\Download;

use CodingTask\Download\Factory\ProviderFactory;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Throwable;

class DownloadManager
{
    public function __construct(
        private readonly ProviderFactory $providerFactory
    ) {
    }

    public function download(string $url): UploadedFile
    {
        $provider = $this->providerFactory->getProvider($url);
        return $provider->download($url);
    }

    public function supports(string $url): bool
    {
        try {
            $this->providerFactory->getProvider($url);
            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
