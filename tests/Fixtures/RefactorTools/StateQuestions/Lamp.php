<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\StateQuestions;

/**
 * A lamp that works out yes-or-no answers from its own state, alone and with what it is given; an answer from given
 * values alone and one from a single condition are left; an answer another reads moves first, and a proof by
 * instanceof and a doc type of a parameter go along as tags.
 */
final class Lamp
{
    public function __construct(
        private bool $isOn,
        private int $brightness,
        private Bulb|null $bulb,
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

    /**
     * @param  list<string>  $colours
     */
    public function glow(array $colours): string
    {
        $isLed = $this->bulb instanceof Bulb && $colours !== [];
        $isWarm = $isLed && $this->isOn;

        return $isWarm ? $this->bulb->colour : '';
    }

    public function isDim(int $brightness, int $limit): bool
    {
        $isBelow = $brightness < $limit && $limit > 0;
        $isOff = ! $this->isOn;

        return $isBelow || $isOff;
    }
}
