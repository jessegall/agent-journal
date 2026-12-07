<?php

declare(strict_types=1);

namespace App\States\Engine\Dtos;

use App\States\Engine\References\Contracts\TickSubjectLock;
use App\Support\References\WorkOccurrence;
use Spatie\LaravelData\Dto;

/**
 * The work subjects one tick command locks: its origin first, then every subject it declares, ordered by state type and
 * subject id, so every command takes its locks in the same order.
 */
final class WorkLockSet extends Dto
{
    /**
     * @param  list<WorkOccurrence>  $others
     */
    private function __construct(public readonly WorkOccurrence $origin, public readonly array $others) {}

    public static function for(WorkOccurrence $origin, object $command): self
    {
        $declared = $command instanceof TickSubjectLock ? $command->lockedSubjects() : [];

        $otherWork = collect($declared)->reject(fn (WorkOccurrence $subject) => $subject->isSameWorkAs($origin))->all();
        $others = array_values($otherWork);

        usort(
            $others,
            fn (WorkOccurrence $first, WorkOccurrence $second) => $first->lockKey() <=> $second->lockKey(),
        );

        return new self($origin, $others);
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
        if (! $this->isTickSubjectLock($command)) {
            return true;
        }

        $held = array_map(fn (WorkOccurrence $subject) => $subject->lockKey(), $this->inLockOrder());

        return array_all(
            $command->lockedSubjects(),
            fn (WorkOccurrence $subject) => in_array($subject->lockKey(), $held, true),
        );
    }

    /** @phpstan-assert-if-true TickSubjectLock $command */
    private function isTickSubjectLock(object $command): bool
    {
        return $command instanceof TickSubjectLock;
    }
}
