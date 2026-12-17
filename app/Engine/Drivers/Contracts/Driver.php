<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Shell\Contracts\ProcessLauncher;

/**
 * One way a provider's program runs, such as Claude's stream-json mode: it starts the program and hands back the run.
 */
interface Driver
{
    /**
     * The key the driver is stored under, such as claude.stream-json.
     */
    public static function key(): string;

    /**
     * The provider whose program the driver runs.
     *
     * @return class-string<AccountProvider>
     */
    public static function provider(): string;

    /**
     * Starts the driver's program and reports its output, hook calls and end to the events.
     */
    public function start(DriverStartOptions $start, DriverListener $events): RunningDriver;

    /**
     * How the driver's program is shown: its name and its product mark.
     */
    public function mark(): DriverMarkData;

    /**
     * How the driver's runs report the files they change.
     */
    public function fileWatcher(): FileWatcher;

    /**
     * The launcher that runs the background processes of the driver's runs.
     *
     * @return class-string<ProcessLauncher>
     */
    public static function processLauncher(): string;
}
