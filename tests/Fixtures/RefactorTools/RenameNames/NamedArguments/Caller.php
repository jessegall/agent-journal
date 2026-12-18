<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameNames\NamedArguments;

use Tests\Fixtures\RefactorTools\RenameNames\NamedArguments\Target\Glow;
use Tests\Fixtures\RefactorTools\RenameNames\NamedArguments\Target\Painter;

/**
 * Passes a colour by its parameter's name to a constructor, an attribute and a method.
 */
final class Caller
{
    #[Glow(shade: 'cold')]
    public string $wall = '';

    /**
     * Makes a glow, naming its colour.
     */
    public function glow(): Glow
    {
        return new Glow(shade: 'cold');
    }

    /**
     * Paints through a typed painter, and through an object the code does not tie to a class, left for a hand fix.
     */
    public function paint(Painter $painter, object $someone): string
    {
        return $painter->paint(shade: 'cold').$someone->paint(shade: 'warm');
    }
}
