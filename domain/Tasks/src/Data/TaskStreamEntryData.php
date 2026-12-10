<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use Carbon\CarbonImmutable;
use Domain\Tasks\Dtos\TaskLogLine;
use Domain\Tasks\Dtos\TaskTransition;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Enums\TaskStreamEntryType;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One entry of a task's Logs: a change of its state or a line its worker logged, with its time, who made it, and its
 * run, absent when the change belongs to no run. Its text is kept exactly as written.
 *
 * @deprecated
 */
#[TypeScript]
final class TaskStreamEntryData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly TaskStreamEntryType $type,
        public readonly CarbonImmutable $at,
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        public readonly int|Optional $runNumber = new Optional(),
        public readonly string|Optional $text = new Optional(),
        public readonly TaskStatus|Optional $fromStatus = new Optional(),
        public readonly TaskStatus|Optional $toStatus = new Optional(),
    ) {}

    public static function ofTransition(TaskTransition $transition): self
    {
        $payloads = array_filter([
            'id' => $transition->id,
            'type' => TaskStreamEntryType::Change,
            'at' => $transition->at,
            'actorType' => $transition->actorType,
            'actorId' => $transition->actorId,
            'runNumber' => $transition->runNumber,
            'text' => $transition->text,
            'fromStatus' => $transition->fromStatus,
            'toStatus' => $transition->toStatus,
        ], fn (mixed $entryValue) => $entryValue !== null);

        return self::from($payloads);
    }

    public static function ofLine(TaskLogLine $line): self
    {
        return self::from([
            'id' => $line->id,
            'type' => TaskStreamEntryType::Log,
            'at' => $line->at,
            'actorType' => $line->actorType,
            'actorId' => $line->actorId,
            'runNumber' => $line->runNumber,
            'text' => $line->text,
        ]);
    }
}
