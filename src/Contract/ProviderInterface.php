<?php

declare(strict_types=1);

namespace CodingTask\Download\Contract;

use Symfony\Component\HttpFoundation\File\UploadedFile;

interface ProviderInterface
{
    public function supports(string $url): bool;

    public function download(string $url): UploadedFile;

    public function getName(): string;

    public function getPriority(): int;
}
