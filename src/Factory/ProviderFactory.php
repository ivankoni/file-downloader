<?php

declare(strict_types=1);

namespace CodingTask\Download\Factory;

use CodingTask\Download\Contract\ProviderInterface;
use CodingTask\Download\Exception\DownloadException;
use CodingTask\Download\Exception\UnsupportedUrlException;

class ProviderFactory
{
    private array $providers = [];

    public function __construct(iterable $providers = [])
    {
        foreach ($providers as $provider) {
            $this->addProvider($provider);
        }

        if (empty($this->providers)) {
            throw new DownloadException('ProviderFactory must have at least one provider');
        }
    }

    public function addProvider(ProviderInterface $provider): void
    {
        $name = $provider->getName();

        if (isset($this->providers[$name])) {
            throw new DownloadException(sprintf(
                'Provider with name "%s" already exists. Each provider type can only be registered once.',
                $name
            ));
        }

        $this->providers[$name] = $provider;

        uasort($this->providers, function (ProviderInterface $a, ProviderInterface $b) {
            return $b->getPriority() <=> $a->getPriority();
        });
    }

    public function getProvider(string $url): ProviderInterface
    {
        foreach ($this->providers as $provider) {
            if ($provider->supports($url)) {
                return $provider;
            }
        }

        throw UnsupportedUrlException::create($url);
    }

    public function getProviders(): array
    {
        return $this->providers;
    }
}
