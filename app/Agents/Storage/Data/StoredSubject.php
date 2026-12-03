<?php

declare(strict_types=1);

namespace App\Agents\Storage\Data;

use App\States\References\SubjectReference;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * The subject of a stored frame, as it is written in the frames column.
 */
final class StoredSubject extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $runNumber,
    ) {}

    public static function fromSubjectReference(SubjectReference $subject): self
    {
        return new self($subject->id, $subject->runNumber);
    }

    public function toReference(): SubjectReference
    {
        return new SubjectReference($this->id, $this->runNumber);
    }
}
