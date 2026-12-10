<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\DriverExit;
use App\Engine\Drivers\DriverOutput;
use App\Engine\Drivers\HookAnswer;
use App\Engine\Drivers\HookCall;

/**
 * What hears a running program: its output, its hook calls, answered at once, and its end.
 */
interface DriverEvents
{
    /**
     * Receives a piece of the program's output.
     */
    public function output(DriverOutput $output): void;

    /**
     * Answers a hook call of the program.
     */
    public function hook(HookCall $call): HookAnswer;

    /**
     * Hears that the program ended.
     */
    public function ended(DriverExit $exit): void;
}
