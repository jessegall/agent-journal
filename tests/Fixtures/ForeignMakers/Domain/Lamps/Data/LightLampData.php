<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignMakers\Domain\Lamps\Data;

/**
 * How bright a lamp is lit.
 */
final class LightLampData
{
    public function __construct(public readonly int $brightness) {}

    /**
     * The values of a lamp lit at the brightness.
     */
    public static function from(int $brightness): self
    {
        return new self($brightness);
    }
}
