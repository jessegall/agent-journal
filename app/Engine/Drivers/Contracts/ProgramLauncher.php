<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\ProgramStart;

/**
 * Launches a provider's program, such as in its agent container, and hands back the line connection to it.
 */
interface ProgramLauncher
{
    /**
     * Launches the program and connects to it.
     */
    public function launch(ProgramStart $start): ProgramConnection;
}
