<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameNames\LocalFromNew;

use Tests\Fixtures\RefactorTools\RenameNames\LocalFromNew\Other\Radio;
use Tests\Fixtures\RefactorTools\RenameNames\LocalFromNew\Target\Walk;

/**
 * Calls a method of the same name on two classes.
 */
final class Caller
{
    /**
     * Calls both on locals made with new.
     */
    public function run(): string
    {
        $walk = new Walk();
        $radio = new Radio();

        return $walk->listen('a').$radio->hear('b');
    }
}
