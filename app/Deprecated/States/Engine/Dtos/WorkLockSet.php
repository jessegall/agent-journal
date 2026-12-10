<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine\Dtos;

use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Engine\References\TickSubjectLock;
use App\Deprecated\Support\References\WorkOccurrence;
use Spatie\LaravelData\Dto;

/**
 * The work subjects one tick command locks: its origin first, then every subject it declares, ordered by state type and
 * subject id, so every command takes its locks in the same order.
 *
 * @deprecated
 */
final class WorkLockSet extends Dto
{
    /**
     * @param  list<WorkOccurrence>  $others
     */
    private function __construct(
        public readonly StackTarget $target,
        public readonly WorkOccurrence $origin,
        public readonly array $others,
    ) {}

    /**
     * The locks of a command the tick of a frame on the target's stack returned, with that frame's work as its origin.
     */
    public static function for(StackTarget $target, WorkOccurrence $origin, object $command): self
    {
        $declared = new TickSubjectLock($command)->lockedSubjects();

        $otherWork = collect($declared)->reject(fn (WorkOccurrence $subject) => $subject->isSameWorkAs($origin))->all();
        $others = array_values($otherWork);

        usort(
            $others,
            fn (WorkOccurrence $first, WorkOccurrence $second) => $first->lockKey() <=> $second->lockKey(),
        );

        return new self($target, $origin, $others);
    }

    /**
     * @return list<WorkOccurrence> origin first
     */
    public function inLockOrder(): array
    {
        return [
            $this->origin,
            ...$this->others,
        ];
    }

    /**
     * Whether every subject the command declares is already in this set, as a command nested inside it needs.
     */
    public function covers(object $command): bool
    {
        $held = array_map(fn (WorkOccurrence $subject) => $subject->lockKey(), $this->inLockOrder());

        return array_all(
            new TickSubjectLock($command)->lockedSubjects(),
            fn (WorkOccurrence $subject) => in_array($subject->lockKey(), $held, true),
        );
    }
}
