<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * A project as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ProjectResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $name,
        public readonly string $folder,
    ) {}

    /**
     * What the user reads once the project is created.
     */
    public function createdNotice(): string
    {
        return "Project {$this->number} created.";
    }
}
