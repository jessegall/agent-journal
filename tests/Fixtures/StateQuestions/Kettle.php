<?php

declare(strict_types=1);

namespace Tests\Fixtures\StateQuestions;

/**
 * A kettle with an answer read after it changed, which is not found, and one that still holds.
 */
final class Kettle
{
    public function __construct(
        private int $tries,
        private bool $isOn,
    ) {}

    public function retry(): bool
    {
        $isNextTry = $this->isOn && $this->tries < 3;

        $this->tries++;

        return $isNextTry;
    }

    public function describe(): bool
    {
        $isBusy = $this->isOn && $this->tries > 0;

        return $isBusy;
    }
}
