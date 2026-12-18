<?php

declare(strict_types=1);

namespace Tests\Fixtures\OptionParameters;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Override;
use Stringable;

/**
 * A lamp whose methods take an Option of a shade in and out of place.
 */
final class Lamp implements Stringable
{
    public function light(
        Option $shade,
        int $brightness,
    ): void {}

    public function switchOn(int $brightness, Option $shade = new None()): void {}

    public function dim(
        int $by,
        Option $shade,
    ): void {}

    public static function create(int $brightness, Option $shade, LampData $data): self
    {
        return new self();
    }

    #[Override]
    public function __toString(): string
    {
        return 'lamp';
    }
}
