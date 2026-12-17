<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameNames\ClassStringValue;

use Tests\Fixtures\RefactorTools\RenameNames\ClassStringValue\Other\Radio;
use Tests\Fixtures\RefactorTools\RenameNames\ClassStringValue\Target\Walk;

/**
 * Holds the classes of a walk and a radio by name, as a model's columns do.
 *
 * @property class-string<Walk> $walk
 * @property class-string<Radio> $radio
 */
final class Caller
{
    /**
     * Calls both through the class names it holds.
     */
    public function run(): string
    {
        return $this->walk::listen('a').$this->radio::hear('b');
    }
}
