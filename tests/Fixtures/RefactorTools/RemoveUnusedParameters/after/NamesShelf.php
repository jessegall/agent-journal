<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RemoveUnusedParameters;

/**
 * Names a shelf by a label its class makes.
 */
trait NamesShelf
{
    abstract private static function labelOf(string $shelf, int $row): string;
}
