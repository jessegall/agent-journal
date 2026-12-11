<?php

declare(strict_types=1);

namespace Domain\Comments\Resources;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * A comment as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class CommentResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $text,
        public readonly string $record,
    ) {}

    /**
     * The notice that says the comment is added.
     */
    public function addedNotice(): string
    {
        return "Comment {$this->number} added.";
    }
}
