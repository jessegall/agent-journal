<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Support\ActorNameRegistry;
use Carbon\CarbonImmutable;
use Domain\Tasks\Dtos\TaskDependencyLink;
use Domain\Tasks\Enums\TaskDependencyTargetType;
use Domain\Tasks\Enums\TaskStatus;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The other task of one wait as the task reader lists it: a task with its number, title and state; a removed task,
 * kept unresolved; or a task the caller may not see, named only as a prerequisite they cannot see. Whether the wait is
 * met, and who skipped it, when and why when it was skipped.
 *
 * @deprecated
 */
#[TypeScript]
final class TaskDependencyItemData extends Data
{
    public function __construct(
        public readonly TaskDependencyTargetType $type,
        public readonly bool $isSatisfied,
        public readonly string|Optional $number = new Optional(),
        public readonly string|Optional $title = new Optional(),
        public readonly TaskStatus|Optional $status = new Optional(),
        public readonly CarbonImmutable|Optional $skippedAt = new Optional(),
        public readonly string|Optional $skippedBy = new Optional(),
        public readonly string|Optional $skipReason = new Optional(),
    ) {}

    public static function ofLink(TaskDependencyLink $link, ActorNameRegistry $names): self
    {
        $payloads = array_filter([
            'type' => $link->number === null ? TaskDependencyTargetType::Removed : TaskDependencyTargetType::Task,
            'isSatisfied' => $link->isSatisfied,
            'number' => $link->number === null ? null : (string) $link->number,
            'title' => $link->title,
            'status' => $link->status,
            'skippedAt' => $link->skippedAt,
            'skippedBy' => self::skippedBy($link, $names),
            'skipReason' => $link->skipReason,
        ], fn (mixed $itemValue) => $itemValue !== null);

        return self::from($payloads);
    }

    private static function skippedBy(TaskDependencyLink $link, ActorNameRegistry $names): string|null
    {
        if ($link->skippedBy === null) {
            return null;
        }

        return $names->nameOf($link->skippedBy) ?? 'Someone who is gone';
    }
}
