<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\PublicMethods;

abstract class Shelf
{
    /**
     * The shelf's title.
     */
    abstract public function title(): string;
}
