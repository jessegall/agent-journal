<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\FactAttributes;

/**
 * A part of a lamp.
 */
interface LampPart
{
    /**
     * The title of the part.
     */
    public static function title(): string;

    /**
     * The places it fits.
     *
     * @return list<string>
     */
    public static function places(): array;

    /**
     * Whether it comes loose.
     */
    public static function isLoose(): bool;
}
