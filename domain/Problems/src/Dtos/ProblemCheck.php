<?php

declare(strict_types=1);

namespace Domain\Problems\Dtos;

use Domain\Problems\Data\ProblemObservation;
use Domain\Problems\Enums\ProblemCheckType;
use Domain\Problems\Exceptions\ProblemCheckMisread;
use Spatie\LaravelData\Dto;

/**
 * One check of a subject: present with its observation, absent with why it cleared, or unavailable.
 */
final class ProblemCheck extends Dto
{
    private function __construct(
        public readonly ProblemCheckType $type,
        private readonly ProblemObservation|null $observation,
        private readonly string|null $explanation,
    ) {}

    public static function present(ProblemObservation $observation): self
    {
        return new self(ProblemCheckType::Present, $observation, null);
    }

    public static function absent(string $explanation): self
    {
        return new self(ProblemCheckType::Absent, null, $explanation);
    }

    public static function unavailable(): self
    {
        return new self(ProblemCheckType::Unavailable, null, null);
    }

    /**
     * What a present check observed.
     *
     * @throws ProblemCheckMisread
     */
    public function observed(): ProblemObservation
    {
        return $this->observation ?? throw ProblemCheckMisread::asCase(ProblemCheckType::Present, $this->type);
    }

    /**
     * Why an absent check cleared its subject.
     *
     * @throws ProblemCheckMisread
     */
    public function clearedBecause(): string
    {
        return $this->explanation ?? throw ProblemCheckMisread::asCase(ProblemCheckType::Absent, $this->type);
    }
}
