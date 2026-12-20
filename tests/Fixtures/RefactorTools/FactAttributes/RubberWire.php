<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\FactAttributes;

use Tests\Fixtures\RefactorTools\FactAttributes\Marks\WireFact;

/**
 * Every rubber wire has one length, which the classes below it take.
 */
#[WireFact('garden')]
abstract class RubberWire implements Wire
{
    public function length(): int
    {
        return 5;
    }
}
