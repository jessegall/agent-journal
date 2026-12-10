<?php

declare(strict_types=1);

namespace App\Deprecated\Support\References;

use App\Deprecated\States\Engine\Enums\NoSubject;
use App\Deprecated\States\Engine\References\Exceptions\WorkOccurrenceStale;
use App\Deprecated\States\References\SubjectReference;

/**
 * One occurrence of the work a frame stands for: its state type, its subject and the run of that subject, such as run
 * 3 of task 41. A finished occurrence never comes alive again; a new run is a new occurrence.
 *
 * @deprecated
 */
final readonly class WorkOccurrence
{
    public function __construct(
        public string $typeKey,
        public SubjectReference|NoSubject $subject,
    ) {}

    /**
     * The occurrence a state of the type about the subject names; a state about no subject is its type's only one.
     */
    public static function of(string $typeKey, SubjectReference|NoSubject $subject): self
    {
        return new self($typeKey, $subject);
    }

    /**
     * The id of the subject the work is about.
     *
     * @throws WorkOccurrenceStale when the work is about no subject
     */
    public function subjectId(): string
    {
        if (! $this->isSubjectReference()) {
            throw WorkOccurrenceStale::withoutSubject($this->typeKey);
        }

        return $this->subject->id;
    }

    /**
     * The run of the subject this occurrence is; the only one, 0, for work about no subject.
     */
    public function occurrenceNumber(): int
    {
        if ($this->hasSubjectReference()) {
            return $this->subject->runNumber;
        }

        return 0;
    }

    /**
     * The key a lock order sorts by: the subject's type and id, whatever its occurrence.
     */
    public function lockKey(): string
    {
        $subjectId = $this->subject instanceof SubjectReference ? $this->subject->id : '';

        return "{$this->typeKey}/{$subjectId}";
    }

    public function isSameWorkAs(self $other): bool
    {
        return $this->lockKey() === $other->lockKey();
    }

    public function description(): string
    {
        $subjectId = $this->subject instanceof SubjectReference ? $this->subject->id : '';
        $number = $this->occurrenceNumber();

        return "{$this->typeKey} {$subjectId} occurrence {$number}";
    }

    /** @phpstan-assert-if-true SubjectReference $this->subject */
    private function isSubjectReference(): bool
    {
        return $this->subject instanceof SubjectReference;
    }

    /** @phpstan-assert-if-true SubjectReference $this->subject */
    private function hasSubjectReference(): bool
    {
        return $this->subject instanceof SubjectReference;
    }
}
