<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameColumns;

/**
 * A lamp, whose property has the name of the column.
 */
final class Lamp
{
    public function __construct(public string $state) {}
}
