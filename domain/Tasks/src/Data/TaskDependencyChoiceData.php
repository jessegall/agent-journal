<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use Domain\Tasks\Dtos\TaskCard;
use Domain\Tasks\Enums\TaskStatus;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task a prerequisite search found: its number, title and state.
 *
 * @deprecated
 */
#[TypeScript]
final class TaskDependencyChoiceData extends Data
{
    public function __construct(
        public readonly string $number,
        public readonly string $title,
        public readonly TaskStatus $status,
    ) {}

    public static function ofCard(TaskCard $card): self
    {
        return new self((string) $card->number, $card->title, $card->status);
    }
}
