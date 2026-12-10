<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameNames\TypedProperty;

use Tests\Fixtures\RefactorTools\RenameNames\TypedProperty\Other\Radio;
use Tests\Fixtures\RefactorTools\RenameNames\TypedProperty\Target\Walk;

/**
 * Calls a method of the same name on two classes.
 */
final class Caller
{
    /**
     * Holds the two classes by their types.
     */
    public function __construct(private Walk $walk, private Radio $radio) {}

    /**
     * Calls both through typed properties.
     */
    public function run(): string
    {
        return $this->walk->listen('a').$this->radio->hear('b');
    }
}
