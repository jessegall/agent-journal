<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameNames\TypedParameter;

use Tests\Fixtures\RefactorTools\RenameNames\TypedParameter\Other\Radio;
use Tests\Fixtures\RefactorTools\RenameNames\TypedParameter\Target\Walk;

/**
 * Calls a method of the same name on two classes.
 */
final class Caller
{
    /**
     * Calls both through typed parameters.
     */
    public function run(Walk $walk, Radio $radio): string
    {
        return $walk->listen('a').$radio->hear('b');
    }
}
