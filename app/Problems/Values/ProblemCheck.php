<?php

declare(strict_types=1);

namespace App\Problems\Values;

use App\Problems\Enums\ProblemCheckType;

/**
 * One check of a subject: present with its observation, absent with why it cleared, or unavailable.
 */
final readonly class ProblemCheck
{
    private function __construct(
        public ProblemCheckType $type,
        public ProblemObservation|null $observation,
        public string $explanation,
    ) {}

    public static function present(ProblemObservation $observation): self
    {
        return new self(ProblemCheckType::Present, $observation, '');
    }

    public static function absent(string $explanation): self
    {
        return new self(ProblemCheckType::Absent, null, $explanation);
    }

    public static function unavailable(): self
    {
        return new self(ProblemCheckType::Unavailable, null, '');
    }
}
