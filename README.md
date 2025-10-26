# Download Library

PHP library for downloading files from various cloud storage providers and direct URLs.

## Features

- Download files from **Google Drive**  links
- Download files from **OneDrive**  links
- Download files from **Direct HTTP/HTTPS URLs**
- Extensible architecture for adding new providers
- Returns `Symfony\Component\HttpFoundation\File\UploadedFile`

## Installation

```bash
composer require coding-task/download
```

## Quick Start

### Simple Usage (Helper Function)

```php
<?php

use function CodingTask\Download\download;

$file = download('https://drive.google.com/file/d/ABC123/view');
```

### Regular Usage (OOP)

```php
<?php

use CodingTask\Download\DownloadManager;
use CodingTask\Download\Factory\ProviderFactory;
use CodingTask\Download\Provider\DirectUrlProvider;
use CodingTask\Download\Provider\GoogleDriveProvider;
use CodingTask\Download\Provider\OneDriveProvider;
use Symfony\Component\HttpClient\HttpClient;

$httpClient = HttpClient::create();

$factory = new ProviderFactory([
    new GoogleDriveProvider($httpClient),
    new OneDriveProvider($httpClient),
    new DirectUrlProvider($httpClient),
]);

$manager = new DownloadManager($factory);

$file = $manager->download('https://drive.google.com/file/d/ABC123/view');
```

### Expert Usage (Custom Provider)

```php
<?php

use CodingTask\Download\DownloadManager;
use CodingTask\Download\Provider\AbstractProvider;
use CodingTask\Download\Factory\ProviderFactory;
use CodingTask\Download\Provider\OneDriveProvider;
use Symfony\Component\HttpClient\HttpClient;

class SpeedyProvider extends AbstractProvider
{
    protected function getDownloadUrl(string $url): string
    {
        return $url;
    }

    public function getName(): string
    {
        return 'speedy';
    }
    
    public function getPriority(): int
    {
        return 999; // sets priority, higher the number = higher priority
    }

    public function supports(string $url): bool
    {
        return str_contains($url, 'speedyprovider.com');
    }

    
}

$fastActionHttpClient = HttpClient::create([
    'timeout' => 1,
    'max_duration' => 5,
]);

$msHttpClient = HttpClient::create([
    'timeout' => 10,
    'max_duration' => 300
]);

$factory = new ProviderFactory([
    new SpeedyProvider($fastActionHttpClient, 524288000), // override default max file size
    new OneDriveProvider($msHttpClient),
]);

$manager = new DownloadManager($factory);

$file = $manager->download('https://speedyprovider.com/document/xy/a1b2c3d4');
```

## Supported URL Formats

### Google Drive

- `https://drive.google.com/file/d/{fileId}`
- `https://docs.google.com/document/d/{fileId}/edit?usp=sharing`
- `https://docs.google.com/presentation/d/{fileId}/edit?usp=sharing`
- `https://docs.google.com/spreadsheets/d/{fileId}`

### OneDrive

- `https://onedrive.live.com/...`
- `https://1drv.ms/...`
- SharePoint URLs

### Direct URLs

- Any HTTP/HTTPS URL
- Supports Content-Disposition headers
- Extracts filename from URL path or headers



## Adding Custom Providers

Create a custom provider by implementing `ProviderInterface`:

```php
<?php

namespace YourNamespace;

use CodingTask\Download\Provider\AbstractProvider;

class DropboxProvider extends AbstractProvider
{
    public function supports(string $url): bool
    {
        return str_contains($url, 'dropbox.com');
    }

    public function getName(): string
    {
        return 'dropbox';
    }

    public function getPriority(): int
    {
        return 200;
    }

    protected function getDownloadUrl(string $url): string
    {
        // Convert share URL to direct download URL
        return str_replace('?dl=0', '?dl=1', $url);
    }
}
```


## Priority System

Providers are checked in order of priority (highest first):

- **200**: Cloud providers (Google Drive, OneDrive)
- **100**: Default priority
- **0**: Direct URL provider (fallback)

## Requirements

- `PHP 8.2+`
- `symfony/http-client`
- `symfony/http-client-contracts`
- `symfony/http-foundation`
- `symfony/mime`

## Extending the Library

### Custom HTTP Client

```php
$customClient = HttpClient::create([
    'timeout' => 60,
    'max_redirects' => 5,
]);

$provider = new GoogleDriveProvider($customClient);
```

### Authentication for private files
```php
$authHttpClient = HttpClient::create([
    'headers' => [
        'Authorization' => 'Bearer ' . $accessToken,
    ],
]);

$provider = new GoogleDriveProvider($authHttpClient);
```

## License

Proprietary
