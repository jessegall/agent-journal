<?php

declare(strict_types=1);

namespace Tests\Fixtures\StateQuestions;

/**
 * A lamp that works out yes-or-no answers from its own state, alone and with what it is given; an answer from given
 * values alone and one from a single condition are left.
 */
final class Lamp
{
    public function __construct(
        private bool $isOn,
        private int $brightness,
    ) {}

    public function label(): string
    {
        $isBright = $this->isOn && $this->brightness > 5;

        return $isBright ? 'bright' : 'dim';
    }

    public function matches(int $brightness, bool $isOn): bool
    {
        $isSame = $this->brightness === $brightness && $this->isOn === $isOn;

        return $isSame;
    }

    public function isDim(int $brightness, int $limit): bool
    {
        $isBelow = $brightness < $limit && $limit > 0;
        $isOff = ! $this->isOn;

        return $isBelow || $isOff;
    }
}
