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
        public readonly Option $shade,
        public readonly int $brightness,
    ) {}

    public static function make(Option $shade, int $brightness, LampData $data): self
    {
        return new self($shade, $brightness);
    }

    public function switchOn(): int
    {
        return $this->glow(new Some('linen'), 3) + $this->glow(new None(), 1) + self::hang(new Some('hook'), 2);
    }

    public static function hang(Option $hook, int $height, int $angle = 0): int
    {
        return $height + $angle;
    }

    public function dim(int $by, Option $shade): int
    {
        return $by;
    }

    private function glow(Option $shade, int $brightness): int
    {
        return $brightness;
    }
}
