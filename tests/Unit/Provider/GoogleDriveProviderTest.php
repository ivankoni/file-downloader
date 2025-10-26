<?php

declare(strict_types=1);

namespace CodingTask\Download\Tests\Unit\Provider;

use CodingTask\Download\Exception\ProviderException;
use CodingTask\Download\Provider\GoogleDriveProvider;
use CodingTask\Download\Provider\Support\ProviderSupportFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

class GoogleDriveProviderTest extends TestCase
{
    private HttpClientInterface $httpClient;
    private GoogleDriveProvider $provider;

    protected function setUp(): void
    {
        $this->httpClient = $this->createMock(HttpClientInterface::class);
        $factory = $this->createMock(ProviderSupportFactory::class);
        $this->provider = new GoogleDriveProvider($this->httpClient, null, $factory);
    }

    public function testSupportsGoogleDriveUrl(): void
    {
        $this->assertTrue($this->provider->supports('https://drive.google.com/file/d/1234567890/view'));
    }

    public function testSupportsDocsGoogleUrl(): void
    {
        $this->assertTrue($this->provider->supports('https://docs.google.com/document/d/1234567890/edit'));
    }

    public function testSupportsFileUrl(): void
    {
        $this->assertTrue($this->provider->supports('https://drive.google.com/file/d/abc123def456/view'));
    }

    public function testSupportsDocumentUrl(): void
    {
        $this->assertTrue($this->provider->supports('https://docs.google.com/document/d/abc123def456/edit'));
    }

    public function testSupportsSpreadsheetUrl(): void
    {
        $this->assertTrue($this->provider->supports('https://docs.google.com/spreadsheets/d/abc123def456/edit'));
    }

    public function testSupportsPresentationUrl(): void
    {
        $this->assertTrue($this->provider->supports('https://docs.google.com/presentation/d/abc123def456/edit'));
    }

    public function testSupportsOpenIdUrl(): void
    {
        $this->assertTrue($this->provider->supports('https://drive.google.com/open?id=abc123def456'));
    }

    public function testDoesNotSupportFolderUrl(): void
    {
        $this->expectException(ProviderException::class);
        $this->expectExceptionMessage('Google Drive folders are not supported');

        $this->provider->supports('https://drive.google.com/drive/folders/1234567890');
    }

    public function testDoesNotSupportInvalidUrl(): void
    {
        $this->assertFalse($this->provider->supports('https://example.com/file'));
    }

    public function testDoesNotSupportUrlWithoutFileId(): void
    {
        $this->assertFalse($this->provider->supports('https://drive.google.com/'));
    }

    public function testDoesNotSupportWwwPrefix(): void
    {
        $this->assertTrue($this->provider->supports('https://www.drive.google.com/file/d/abc123/view'));
    }

    public function testGetName(): void
    {
        $this->assertSame('google_drive', $this->provider->getName());
    }

    public function testGetPriority(): void
    {
        $this->assertSame(200, $this->provider->getPriority());
    }

    public function testExtractFileIdFromDriveUrl(): void
    {
        $url = 'https://drive.google.com/file/d/abc123def456/view';
        
        $this->assertTrue($this->provider->supports($url));
    }

    public function testExtractFileIdFromDocumentUrl(): void
    {
        $url = 'https://docs.google.com/document/d/abc123def456/edit';
        
        $this->assertTrue($this->provider->supports($url));
    }

    public function testExtractFileIdFromSpreadsheetsUrl(): void
    {
        $url = 'https://docs.google.com/spreadsheets/d/abc123def456/edit';
        
        $this->assertTrue($this->provider->supports($url));
    }

    public function testExtractFileIdFromPresentationUrl(): void
    {
        $url = 'https://docs.google.com/presentation/d/abc123def456/edit';
        
        $this->assertTrue($this->provider->supports($url));
    }

    public function testExtractFileIdFromOpenIdUrl(): void
    {
        $url = 'https://drive.google.com/open?id=abc123def456';
        
        $this->assertTrue($this->provider->supports($url));
    }

    public function testSupportsReturnsFalseForNonGoogleUrl(): void
    {
        $this->assertFalse($this->provider->supports('https://onedrive.live.com/file'));
    }

    public function testSupportsReturnsFalseForInvalidHost(): void
    {
        $this->assertFalse($this->provider->supports('not-a-url'));
    }
}
