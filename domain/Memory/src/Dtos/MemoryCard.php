<?php

declare(strict_types=1);

namespace Domain\Memory\Dtos;

use Domain\Memory\Models\Memory;
use Domain\Memory\Resources\MemoryResource;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * One memory as its owner's list shows it.
 *
 * @deprecated
 */
final class MemoryCard extends Dto
{
    #[Computed, Ulid]
    public string $id {
        get => $this->memory->id;
    }

    #[Computed]
    public int $number {
        get => $this->memory->number;
    }

    #[Computed]
    public string $text {
        get => $this->memory->text;
    }

    #[Computed]
    public int $weight {
        get => $this->memory->weight;
    }

    #[Computed]
    public int $revision {
        get => $this->memory->revision;
    }

    public function __construct(
        #[Hidden]
        public readonly MemoryResource $memory,
    ) {}

    public static function cardOf(Memory $memory): self
    {
        return new self($memory->asResource());
    }
}
