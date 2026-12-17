<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameNames\NarrowedVariable;

use Tests\Fixtures\RefactorTools\RenameNames\NarrowedVariable\Other\Radio;
use Tests\Fixtures\RefactorTools\RenameNames\NarrowedVariable\Target\Walk;

/**
 * Calls a method of the same name on whichever of two classes it is handed.
 */
final class Caller
{
    /**
     * Calls the walk inside an if that tests it and to the right of an && that tests it, and the radio inside an if.
     */
    public function run(object $thing): string
    {
        if ($thing instanceof Walk) {
            return $thing->listen('a');
        }

        if ($thing instanceof Radio) {
            return $thing->hear('b');
        }

        return $thing instanceof Walk && $thing->listen('c') !== '' ? 'walk' : '';
    }
}
