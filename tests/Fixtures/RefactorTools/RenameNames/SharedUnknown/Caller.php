<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameNames\SharedUnknown;

use Tests\Fixtures\RefactorTools\RenameNames\SharedUnknown\Other\Radio;
use Tests\Fixtures\RefactorTools\RenameNames\SharedUnknown\Target\Walk;

/**
 * Calls a method of the same name on two classes.
 */
final class Caller
{
    /**
     * Calls a receiver nothing declares the type of, while two classes have the method.
     */
    public function run($thing): string
    {
        return $thing->hear('a');
    }
}
