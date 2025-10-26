<?php

declare(strict_types=1);

namespace CodingTask\Download\Tests\Unit\Factory;

use CodingTask\Download\Contract\ProviderInterface;
use CodingTask\Download\Exception\DownloadException;
use CodingTask\Download\Exception\UnsupportedUrlException;
use CodingTask\Download\Factory\ProviderFactory;
use PHPUnit\Framework\TestCase;

class ProviderFactoryTest extends TestCase
{
    public function testConstructorRequiresAtLeastOneProvider(): void
    {
        $provider = $this->createMockProvider('test', 100);

        $factory = new ProviderFactory([$provider]);

        $this->assertCount(1, $factory->getProviders());
    }

    public function testConstructorThrowsWithNoProviders(): void
    {
        $this->expectException(DownloadException::class);
        $this->expectExceptionMessage('ProviderFactory must have at least one provider');

        new ProviderFactory([]);
    }

    public function testAddProvider(): void
    {
        $provider1 = $this->createMockProvider('provider1', 100);
        $provider2 = $this->createMockProvider('provider2', 200);

        $factory = new ProviderFactory([$provider1]);
        $factory->addProvider($provider2);

        $this->assertCount(2, $factory->getProviders());
    }

    public function testAddProviderThrowsOnDuplicate(): void
    {
        $provider1 = $this->createMockProvider('same_name', 100);
        $provider2 = $this->createMockProvider('same_name', 200);

        $factory = new ProviderFactory([$provider1]);

        $this->expectException(DownloadException::class);
        $this->expectExceptionMessage('Provider with name "same_name" already exists');

        $factory->addProvider($provider2);
    }

    public function testGetProviderReturnsSupportedProvider(): void
    {
        $provider1 = $this->createMockProvider('provider1', 100);
        $provider2 = $this->createMockProvider('provider2', 200);

        $provider1->method('supports')->willReturn(false);
        $provider2->method('supports')->willReturn(true);

        $factory = new ProviderFactory([$provider1, $provider2]);

        $result = $factory->getProvider('https://example.com/file');

        $this->assertSame($provider2, $result);
    }

    public function testGetProviderThrowsOnUnsupportedUrl(): void
    {
        $provider = $this->createMockProvider('provider', 100);
        $provider->method('supports')->willReturn(false);

        $factory = new ProviderFactory([$provider]);

        $this->expectException(UnsupportedUrlException::class);

        $factory->getProvider('https://unsupported.com/file');
    }

    public function testProvidersAreSortedByPriority(): void
    {
        $lowPriority = $this->createMockProvider('low', 50);
        $mediumPriority = $this->createMockProvider('medium', 100);
        $highPriority = $this->createMockProvider('high', 200);

        $factory = new ProviderFactory([$lowPriority, $highPriority, $mediumPriority]);

        $providers = $factory->getProviders();
        $names = array_map(fn($p) => $p->getName(), $providers);

        $this->assertSame(['high', 'medium', 'low'], array_values($names));
    }

    public function testGetProvidersPriority(): void
    {
        $provider1 = $this->createMockProvider('provider1', 100);
        $provider2 = $this->createMockProvider('provider2', 200);

        $provider1->method('supports')->willReturn(true);
        $provider2->method('supports')->willReturn(true);

        $factory = new ProviderFactory([$provider1, $provider2]);

        $result = $factory->getProvider('https://example.com/file');

        $this->assertSame($provider2, $result);
    }

    public function testGetProviders(): void
    {
        $provider1 = $this->createMockProvider('provider1', 100);
        $provider2 = $this->createMockProvider('provider2', 200);

        $factory = new ProviderFactory([$provider1, $provider2]);

        $providers = $factory->getProviders();

        $this->assertCount(2, $providers);
        $this->assertContains($provider1, $providers);
        $this->assertContains($provider2, $providers);
    }

    private function createMockProvider(string $name, int $priority): ProviderInterface
    {
        $provider = $this->createMock(ProviderInterface::class);
        $provider->method('getName')->willReturn($name);
        $provider->method('getPriority')->willReturn($priority);

        return $provider;
    }
}
