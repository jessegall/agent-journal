<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameNames\LocalFromCall;

use Tests\Fixtures\RefactorTools\RenameNames\LocalFromCall\Other\Radio;
use Tests\Fixtures\RefactorTools\RenameNames\LocalFromCall\Target\Walk;

/**
 * Calls a method of the same name on two classes.
 */
final class Caller
{
    /**
     * Calls both on locals given by calls with a declared return type.
     */
    public function run(): string
    {
        $walk = $this->walk();
        $radio = $this->radio();

        return $walk->listen('a').$radio->hear('b');
    }

    /**
     * The walk.
     */
    private function walk(): Walk
    {
        return new Walk();
    }

    /**
     * The radio.
     */
    private function radio(): Radio
    {
        return new Radio();
    }
}
