<?php

declare(strict_types=1);

namespace Domain\Problems\Dtos;

use Domain\Problems\Data\ProblemObservation;
use Domain\Problems\Enums\ProblemFindingType;
use Domain\Problems\Exceptions\ProblemFindingMisread;
use Spatie\LaravelData\Dto;

/**
 * One check of a subject: present with its observation, absent with why it cleared, or unavailable.
 *
 * @deprecated
 */
final class ProblemFinding extends Dto
{
    private function __construct(
        public readonly ProblemFindingType $type,
        private readonly ProblemObservation|null $observation = null,
        private readonly string|null $explanation = null,
    ) {}

    public static function present(ProblemObservation $observation): self
    {
        return new self(ProblemFindingType::Present, $observation);
    }

    public static function absent(string $explanation): self
    {
        return new self(ProblemFindingType::Absent, null, $explanation);
    }

    public static function unavailable(): self
    {
        return new self(ProblemFindingType::Unavailable);
    }

    /**
     * What a present check observed.
     *
     * @throws ProblemFindingMisread
     */
    public function observed(): ProblemObservation
    {
        return $this->observation ?? throw ProblemFindingMisread::asCase(ProblemFindingType::Present, $this->type);
    }

    /**
     * Why an absent check cleared its subject.
     *
     * @throws ProblemFindingMisread
     */
    public function clearedBecause(): string
    {
        return $this->explanation ?? throw ProblemFindingMisread::asCase(ProblemFindingType::Absent, $this->type);
    }
}
