<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\DriverExit;
use App\Engine\Drivers\DriverOutput;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;

/**
 * What receives a running program's output, its hook calls (answered at once) and its end.
 */
interface DriverListener
{
    /**
     * Receives a piece of the program's output.
     */
    public function output(DriverOutput $output): void;

    /**
     * Receives the tokens the program used for its model since it last reported some.
     */
    public function addTokens(int $tokens): void;

    /**
     * Answers a hook call of the program.
     */
    public function hook(HookCall $call): HookResponse;

    /**
     * Receives the end of the program.
     */
    public function ended(DriverExit $exit): void;
}
