<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameNames\UniqueUnknown;

/**
 * Calls a method of the same name on two classes.
 */
final class Caller
{
    /**
     * Calls a receiver nothing declares the type of, while one class has the method.
     */
    public function run($thing): string
    {
        return $thing->listen('a');
    }
}
