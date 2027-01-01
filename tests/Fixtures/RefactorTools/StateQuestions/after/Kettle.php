<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\StateQuestions;

/**
 * A kettle whose answers are read after it changed, which stay, and beside them answers that still hold.
 */
final class Kettle
{
    private const int MOST_TRIES = 3;

    public function __construct(
        private int $tries,
        private bool $isOn,
    ) {}

    public function retry(): void
    {
        $isNextTry = $this->isTryOver() && $this->tries < self::MOST_TRIES;

        $this->tries++;
        $this->save();

        if ($isNextTry) {
            $this->save();
        }

        if ($isNextTry) {
            $this->save();
        }
    }

    public function boil(): string
    {
        $isCold = ! $this->isOn && $this->tries === 0;

        $this->isOn = true;

        return $isCold ? 'cold' : 'warm';
    }

    public function fill(int $cups): int
    {
        $isFree = $this->isOn && $this->tries < self::MOST_TRIES;
        $filled = 0;

        while ($filled < $cups) {
            $filled = $isFree ? $filled + 1 : $cups;

            $this->save();
        }

        return $filled;
    }

    public function report(): string
    {
        $isOver = $this->isTryOver();
        $this->tries++;

        return $this->isDone($isOver) ? 'done' : 'busy';
    }
    /**
     * Whether it is done.
     */
    private function isDone(bool $isOver): bool
    {
        return $isOver && $this->isOn;
    }

    public function describe(): string
    {
        $label = $this->isBusy() ? 'busy' : 'idle';

        $this->save();

        return $label;
    }
    /**
     * Whether it is busy.
     */
    private function isBusy(): bool
    {
        return $this->isOn && $this->tries > 0;
    }

    public function countHot(int $cups): int
    {
        $filled = 0;

        while ($filled < $cups) {
            $filled = $this->isHot() ? $filled + 1 : $cups;
        }

        return $filled;
    }
    /**
     * Whether it is hot.
     */
    private function isHot(): bool
    {
        return $this->isOn && $this->tries > 0;
    }

    private function isTryOver(): bool
    {
        return $this->tries > 0;
    }

    private function save(): void {}
}
