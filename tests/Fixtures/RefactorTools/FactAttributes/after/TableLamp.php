<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\FactAttributes;

use Tests\Fixtures\RefactorTools\FactAttributes\Marks\Label;
/**
 * A lamp for a table.
 */
#[Label('table')]
final class TableLamp extends Lamp
{
}
