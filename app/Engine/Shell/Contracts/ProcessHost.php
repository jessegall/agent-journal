<?php

declare(strict_types=1);

namespace App\Engine\Shell\Contracts;

/**
 * What a process runs in: the driver of an agent's run, or the journal itself.
 */
interface ProcessHost
{
    /**
     * The launcher that starts, reads and stops the background processes there.
     *
     * @return class-string<ProcessLauncher>
     */
    public static function processLauncher(): string;
}
