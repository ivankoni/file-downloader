<?php

declare(strict_types=1);

namespace CodingTask\Download;

use CodingTask\Download\Factory\ProviderFactory;
use CodingTask\Download\Provider\DirectUrlProvider;
use CodingTask\Download\Provider\GoogleDriveProvider;
use CodingTask\Download\Provider\OneDriveProvider;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpFoundation\File\UploadedFile;

if (!function_exists('CodingTask\Download\download')) {
    function download(string $url): UploadedFile
    {
        $httpClient = HttpClient::create();

        $factory = new ProviderFactory([
            new GoogleDriveProvider($httpClient),
            new OneDriveProvider($httpClient),
            new DirectUrlProvider($httpClient),
        ]);

        $manager = new DownloadManager($factory);

        return $manager->download($url);
    }
}
