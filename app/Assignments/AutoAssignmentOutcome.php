<?php

declare(strict_types=1);

namespace App\Assignments;

use App\Assignments\Enums\AutoAssignmentOutcomeType;
use App\Support\Data\RecordIdentity;

final readonly class AutoAssignmentOutcome
{
    private function __construct(
        public AutoAssignmentOutcomeType $type,
        public RecordIdentity|null $record = null,
    ) {}

    public static function assigned(RecordIdentity $record): self
    {
        return new self(AutoAssignmentOutcomeType::Assigned, $record);
    }

    public static function unchanged(): self
    {
        return new self(AutoAssignmentOutcomeType::Unchanged);
    }

    public static function full(): self
    {
        return new self(AutoAssignmentOutcomeType::Full);
    }

    public static function noCandidate(): self
    {
        return new self(AutoAssignmentOutcomeType::NoCandidate);
    }

    public static function unavailable(): self
    {
        return new self(AutoAssignmentOutcomeType::Unavailable);
    }

    public static function off(): self
    {
        return new self(AutoAssignmentOutcomeType::Off);
    }

    public function isAssigned(): bool
    {
        return $this->type === AutoAssignmentOutcomeType::Assigned;
    }
}
