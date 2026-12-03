<?php

declare(strict_types=1);

namespace Domain\Questions\Dtos;

use Spatie\LaravelData\Dto;

/**
 * A question as another domain shows it: its id, its first line, the inbox it was asked in and its project.
 */
final class QuestionSummary extends Dto
{
    public function __construct(
        public readonly string $id,
        public readonly string $firstLine,
        public readonly string $inboxId,
        public readonly string $projectId,
    ) {}
}
