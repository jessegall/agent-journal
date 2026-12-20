<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\FactAttributes;

use Tests\Fixtures\RefactorTools\FactAttributes\Marks\WireFact;
/**
 * A red wire of the length of every rubber wire.
 */
#[WireFact('garden', 'red', 5)]
final class RedWire extends RubberWire
{
}
