<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\OptionDefaults;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * A lamp whose Options of a shade stand in and out of place.
 */
final class Lamp
{
    public function __construct(
        public readonly int $brightness,
        public readonly Option $shade = new None(),
    ) {}

    public static function make(int $brightness, Option $shade, LampData $data): self
    {
        return new self($brightness, $shade);
    }

    public function switchOn(): int
    {
        return $this->glow(3, new Some('linen')) + $this->glow(1, new None()) + self::hang(2, hook: new Some('hook'));
    }

    public static function hang(int $height, int $angle = 0, Option $hook = new None()): int
    {
        return $height + $angle;
    }

    public function dim(int $by, Option $shade = new None()): int
    {
        return $by;
    }

    private function glow(int $brightness, Option $shade = new None()): int
    {
        return $brightness;
    }
}
