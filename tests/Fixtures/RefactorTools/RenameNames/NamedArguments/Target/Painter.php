<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameNames\NamedArguments\Target;

/**
 * Paints walls.
 */
final class Painter
{
    /**
     * Paints the wall in the colour.
     */
    public function paint(string $shade): string
    {
        return $shade;
    }
}
