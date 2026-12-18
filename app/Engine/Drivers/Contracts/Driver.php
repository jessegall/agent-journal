<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRun;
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

    /**
     * The notice that an agent of the driver is offline while no run of it is active; none for a driver the journal
     * starts itself, whose agent is never offline.
     *
     * @return Option<string>
     */
    public static function offlineNotice(): Option;

    /**
     * The note an agent of the driver shows in place of its model and effort choices; none for a driver whose next turn
     * takes the chosen ones.
     *
     * @return Option<string>
     */
    public static function settingsNote(): Option;

    /**
     * Why the run keeps its agent busy, such as a terminal that is still open or a turn that works; none when it does not.
     *
     * @param  DriverRun  $run
     * @return Option<string>
     */
    public static function busyNotice(DriverRun $run): Option;

    /**
     * The driver an agent of this driver works on once it moves to the account, in the same place it works now; none
     * when it cannot work on that account there.
     *
     * @param  Account  $account
     * @return Option<class-string<Driver>>
     */
    public static function driverOn(Account $account): Option;

    /**
     * Whether the driver's agent works in its container on the journal's server, so its turn, its background processes
     * and the files given to it live there; an agent on the user's machine answers no.
     */
    public static function worksInAgentContainer(): bool;
}
