<?php

declare(strict_types=1);

namespace Tests\Fixtures\PositiveQuestions;

/**
 * The parts of a lamp, which answer the positive questions.
 */
final class LampParts
{
    public function __construct(
        private bool $isOn,
        private bool $hasBulb,
        private bool $isVisible,
    ) {}

    /**
     * Whether it is on.
     */
    public function isOn(): bool
    {
        return $this->isOn;
    }

    /**
     * Whether it has a bulb.
     */
    public function hasBulb(): bool
    {
        return $this->hasBulb;
    }

    /**
     * Whether it is visible.
     */
    public function isVisible(): bool
    {
        return $this->isVisible;
    }

    /**
     * Whether it is ready.
     */
    public function isReady(): bool
    {
        return $this->isOn && $this->hasBulb;
    }

    /**
     * Whether it has errors.
     */
    public function hasErrors(): bool
    {
        return ! $this->hasBulb;
    }

    /**
     * Whether it is bright.
     */
    public function isBright(): bool
    {
        return $this->isOn && $this->isVisible;
    }

    /**
     * Whether it is plugged in.
     */
    public function isPlugged(): bool
    {
        return $this->isOn;
    }

    /**
     * Turns it, and whether it turned.
     */
    public function turn(): bool
    {
        $this->isOn = ! $this->isOn;

        return $this->isOn;
    }
}
