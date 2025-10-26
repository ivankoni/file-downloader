<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use CodingTask\Download\DownloadManager;
use CodingTask\Download\Factory\ProviderFactory;
use CodingTask\Download\Provider\DirectUrlProvider;
use CodingTask\Download\Provider\GoogleDriveProvider;
use CodingTask\Download\Provider\OneDriveProvider;
use CodingTask\Download\Exception\DownloadException;
use Symfony\Component\HttpClient\HttpClient;

echo "=== Download Library Examples ===\n\n";

$httpClient = HttpClient::create();

$factory = new ProviderFactory([
    new GoogleDriveProvider($httpClient),
    new OneDriveProvider($httpClient),
    new DirectUrlProvider($httpClient),
]);

$manager = new DownloadManager($factory);

$examples = [
    [
        'name' => 'Direct URL',
        'url' => 'https://www.w3.org/WAI/ER/tests/xhtml/testfiles/resources/pdf/dummy.pdf',
    ],
];

foreach ($examples as $example) {
    echo "Example: {$example['name']}\n";
    echo "URL: {$example['url']}\n";

    try {
        if ($manager->supports($example['url'])) {
            echo "✓ URL is supported\n";
            
            echo "Downloading...\n";
            $file = $manager->download($example['url']);

            echo "✓ Download successful!\n";
            echo "  Filename: {$file->getClientOriginalName()}\n";
            echo "  Size: " . number_format($file->getSize()) . " bytes\n";
            echo "  MIME Type: {$file->getClientMimeType()}\n";
            echo "  Path: {$file->getPathname()}\n";
            
            if (file_exists($file->getPathname())) {
                unlink($file->getPathname());
                echo "  ✓ Cleaned up temporary file\n";
            }
        } else {
            echo "✗ URL is not supported\n";
        }
    } catch (DownloadException $e) {
        echo "✗ Download failed: {$e->getMessage()}\n";
    }

    echo "\n" . str_repeat('-', 80) . "\n\n";
}

echo "\n=== Helper Function Example ===\n\n";

use function CodingTask\Download\download;

try {
    echo "Using helper function...\n";
    $file = download('https://www.w3.org/WAI/ER/tests/xhtml/testfiles/resources/pdf/dummy.pdf');
    echo "✓ Downloaded: {$file->getClientOriginalName()}\n";
    echo "  Size: " . number_format($file->getSize()) . " bytes\n";
    
    if (file_exists($file->getPathname())) {
        unlink($file->getPathname());
    }
} catch (DownloadException $e) {
    echo "✗ Error: {$e->getMessage()}\n";
}

echo "\nDone!\n";
