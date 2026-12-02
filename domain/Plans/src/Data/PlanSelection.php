<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use Spatie\LaravelData\Dto;

/**
 * The plan selected for reading: none asked for, one found with its brief (inside the current filter or not), or one
 * that cannot be read, which carries no title and no brief.
 */
final class PlanSelection extends Dto
{
    private function __construct(
        public readonly PlanCard|null $card,
        public readonly bool $wasRequested,
        public readonly bool $isInsideFilter,
        public readonly string $brief,
    ) {}

    public static function none(): self
    {
        return new self(null, false, false, '');
    }

    public static function missing(): self
    {
        return new self(null, true, false, '');
    }

    public static function found(PlanCard $card, bool $isInsideFilter, string $brief): self
    {
        return new self($card, true, $isInsideFilter, $brief);
    }

    public function isMissing(): bool
    {
        return $this->wasRequested && $this->card === null;
    }
}
