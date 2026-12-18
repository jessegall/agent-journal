<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ApiPlainValues\Domain\Lamps\Data;

/**
 * How bright a lamp is lit, and in which colour.
 */
final class LightLampData
{
    public function __construct(
        public readonly int $brightness,
        public readonly string $colour = 'white',
    ) {}

    /**
     * The values given by name.
     *
     * @param  array<string, mixed>  $values
     */
    public static function from(array $values): self
    {
        return new self(...$values);
    }
}
