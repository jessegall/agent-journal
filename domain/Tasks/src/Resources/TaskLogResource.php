<?php

declare(strict_types=1);

namespace Domain\Tasks\Resources;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * A task's log line as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class TaskLogResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $taskId,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $text,
        public readonly bool $isImportant,
    ) {}
}
