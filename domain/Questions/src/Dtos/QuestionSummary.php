<?php

declare(strict_types=1);

namespace Domain\Questions\Dtos;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * A question as another domain shows it: its id, its first line, the inbox it was asked in and its project.
 *
 * @deprecated
 */
final class QuestionSummary extends Dto
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $firstLine,
        #[Ulid]
        public readonly string $inboxId,
        #[Ulid]
        public readonly string $projectId,
    ) {}
}
