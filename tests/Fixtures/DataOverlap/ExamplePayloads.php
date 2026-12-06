<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataOverlap;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Resource;

final class FirstPayload extends Data
{
    public function __construct(
        public string $id,
        public string $label,
        public string $description,
        public bool $isActive,
        public int $revision,
    ) {}
}

final class SecondPayload extends Dto
{
    public function __construct(
        public readonly string $id,
        public readonly string $label,
        public readonly string $description,
        public readonly bool $isActive,
        public readonly int $revision,
    ) {}
}

final class EntryResource extends Resource
{
    public function __construct(
        public string $id,
        public string $label,
        public string $description,
        public string $owner,
        public string $code,
        public string $createdAt,
    ) {}
}

final class EntryPreview extends Data
{
    public function __construct(
        public string $id,
        public string $owner,
        public string $code,
        public string $createdAt,
    ) {}
}

final class EntryLabel extends Data
{
    public function __construct(
        public string $id,
        public string $label,
        public string $description,
    ) {}
}
