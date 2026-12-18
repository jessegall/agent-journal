<?php

declare(strict_types=1);

namespace Tests\Fixtures\PositiveQuestions;

/**
 * A toggle whose conditions repeat a check or hold one beside its negation, and conditions that do neither: different
 * checks, calls that may answer differently each time, and a check repeated inside a join of another kind.
 */
final class Toggle
{
    public function __construct(
        private LampParts $parts,
        private bool $isOn,
        private bool $isLocked,
    ) {}

    /**
     * Whether it may be flipped.
     */
    public function canFlip(): bool
    {
        return $this->isOn && ! $this->isLocked && $this->isOn;
    }

    /**
     * Whether it is loose.
     */
    public function isLoose(): bool
    {
        return $this->parts->isBright() || $this->parts->isBright();
    }

    /**
     * Whether it is stuck.
     */
    public function isStuck(): bool
    {
        return $this->isLocked && ! $this->isLocked;
    }

    /**
     * Whether it works anyway.
     */
    public function isAnyway(): bool
    {
        return $this->parts->isBright() || ! $this->parts->isBright();
    }

    /**
     * Whether it is ready.
     */
    public function isReady(): bool
    {
        return $this->isOn && ! $this->isLocked;
    }

    /**
     * Whether it turned twice.
     */
    public function hasTurnedTwice(): bool
    {
        return $this->parts->turn() && $this->parts->turn();
    }

    /**
     * Whether it is on, locked or not.
     */
    public function isOnAnyway(): bool
    {
        return $this->isOn && ($this->isLocked || $this->isOn);
    }
}
