<?php

declare(strict_types=1);

namespace App\Engine\Background\Contracts;

/**
 * Work of a domain that goes on for as long as the journal runs, such as a program kept open. One process gives each its
 * turn, round after round, and keeps the same object, so a class may hold what it started.
 */
interface BackgroundWork
{
    /**
     * One short round, every second: it starts what is missing and looks at what runs, and never waits.
     */
    public function run(): void;

    /**
     * Ends what the work started, as the journal stops or starts anew.
     */
    public function stop(): void;
}
