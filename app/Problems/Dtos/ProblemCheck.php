<?php

declare(strict_types=1);

namespace App\Problems\Dtos;

use App\Problems\Enums\ProblemCheckType;
use Spatie\LaravelData\Dto;
use App\Problems\Data\ProblemObservation;

/**
 * One check of a subject: present with its observation, absent with why it cleared, or unavailable.
 */
final class ProblemCheck extends Dto
{
    private function __construct(
        public readonly ProblemCheckType $type,
        public readonly ProblemObservation|null $observation,
        public readonly string $explanation,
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
