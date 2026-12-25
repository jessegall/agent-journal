<?php

declare(strict_types=1);

namespace Tests\Fixtures\UnusedParameterCallers;

/**
 * Names a row by a label its class makes.
 */
trait NamesRow
{
    abstract private static function labelOf(string $shelf, int $row): string;
}
