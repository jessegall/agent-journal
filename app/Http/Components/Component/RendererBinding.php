<?php

declare(strict_types=1);

namespace App\Http\Components\Component;

final readonly class RendererBinding
{
    public function __construct(
        public string $owner,
        public string $path,
        public string $file,
        public bool $isNative,
        public bool $isLayoutPart,
    ) {}

    public function wireKey(): string
    {
        return "{$this->owner}:{$this->path}";
    }
}
