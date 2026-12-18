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
        return $this->isBright() ? 'bright' : 'dim';
    }
    /**
     * Whether it is bright.
     */
    private function isBright(): bool
    {
        return $this->isOn && $this->brightness > 5;
    }

    public function matches(int $brightness, bool $isOn): bool
    {
        return $this->isSame($brightness, $isOn);
    }
    /**
     * Whether it is same.
     */
    private function isSame(int $brightness, bool $isOn): bool
    {
        return $this->brightness === $brightness && $this->isOn === $isOn;
    }

    /**
     * @param  list<string>  $colours
     */
    public function glow(array $colours): string
    {
        return $this->isWarm($colours) ? $this->bulb->colour : '';
    }
    /**
     * Whether it is warm.
     *
     * @param  list<string>  $colours
     * @phpstan-assert-if-true Bulb $this->bulb
     * @return bool
     */
    private function isWarm(array $colours): bool
    {
        return $this->isLed($colours) && $this->isOn;
    }
    /**
     * Whether it is led.
     *
     * @param  list<string>  $colours
     * @phpstan-assert-if-true Bulb $this->bulb
     * @return bool
     */
    private function isLed(array $colours): bool
    {
        return $this->bulb instanceof Bulb && $colours !== [];
    }

    public function isDim(int $brightness, int $limit): bool
    {
        $isBelow = $brightness < $limit && $limit > 0;
        $isOff = ! $this->isOn;

        return $isBelow || $isOff;
    }
}
