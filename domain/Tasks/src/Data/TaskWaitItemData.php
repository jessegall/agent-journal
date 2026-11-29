<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Enums\TaskWaitTargetType;
use Domain\Tasks\Values\TaskWaitLink;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The other task of one wait as the task reader lists it: a task with its number, title and state; a removed task,
 * kept unresolved; or a task the caller may not see, named only as a prerequisite they cannot see. Whether the wait is
 * met, and who skipped it, when and why when it was skipped.
 */
#[TypeScript]
final class TaskWaitItemData extends Data
{
    public function __construct(
        public readonly TaskWaitTargetType $type,
        public readonly bool $isSatisfied,
        public readonly string|Optional $number = new Optional(),
        public readonly string|Optional $title = new Optional(),
        public readonly TaskStatus|Optional $status = new Optional(),
        public readonly string|Optional $skippedAt = new Optional(),
        public readonly string|Optional $skippedByType = new Optional(),
        public readonly string|Optional $skippedById = new Optional(),
        public readonly string|Optional $skipReason = new Optional(),
    ) {}

    public static function ofLink(TaskWaitLink $link): self
    {
        return self::from(array_filter([
            'type' => $link->number === null ? TaskWaitTargetType::Removed : TaskWaitTargetType::Task,
            'isSatisfied' => $link->isSatisfied,
            'number' => $link->number === null ? null : (string) $link->number,
            'title' => $link->title,
            'state' => $link->status,
            'skippedAt' => $link->skippedAt?->toIso8601String(),
            'skippedByType' => $link->skippedBy?->type,
            'skippedById' => $link->skippedBy?->id,
            'skipReason' => $link->skipReason,
        ], fn (mixed $itemValue) => $itemValue !== null));
    }
}
