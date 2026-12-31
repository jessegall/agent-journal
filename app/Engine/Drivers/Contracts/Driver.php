<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\CleanUp\CleanUpStatus;
use App\Engine\Drivers\CleanUp\Contracts\AgentCopy;
use App\Engine\Drivers\CleanUp\Exceptions\CleanUpRefused;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\Dto\UsageReporting;
use App\Engine\Drivers\Enums\BusyPeriod;
use App\Engine\Drivers\Enums\RunLifetime;
use App\Engine\Options\Option;
use App\Engine\Shell\Contracts\ProcessHost;

/**
 * One way a provider's driver runs, such as Claude's stream-json mode. What the journal does with it beyond this, such
 * as starting it itself, a contract of its own says.
 */
interface Driver extends ProcessHost
{
    /**
     * The key the driver is stored under, such as claude.stream-json.
     */
    public static function key(): string;

    /**
     * The key that tells the driver's sessions apart from those of another; drivers that go on in each other's sessions
     * give the same one.
     */
    public static function sessionKey(): string;

    /**
     * The provider whose driver the driver runs.
     *
     * @return class-string<AccountProvider>
     */
    public static function provider(): string;

    /**
     * How the driver is shown: its name and its product mark.
     */
    public function mark(): DriverMarkData;

    /**
     * How the driver's runs report the files they change.
     */
    public function fileWatcher(): FileWatcher;

    /**
     * The note an agent of the driver shows in place of its model and effort choices; none for a driver whose next turn
     * takes the chosen ones.
     *
     * @return Option<string>
     */
    public static function settingsNote(): Option;

    /**
     * Which of its account's limits and tokens a run of the driver reports.
     */
    public static function usageReporting(): UsageReporting;

    /**
     * How long a run of the driver keeps its agent busy.
     */
    public static function busyWhile(): BusyPeriod;

    /**
     * What ends a run of the driver.
     */
    public static function lifetime(): RunLifetime;

    /**
     * The driver an agent of this driver works on once it moves to the account, in the same place it works now; none
     * when it cannot work on that account there.
     *
     * @param  AccountContract  $account
     * @return Option<class-string<Driver>>
     */
    public static function driverOn(AccountContract $account): Option;

    /**
     * Whether the driver's agent works in its container on the journal's server, so its turn, its background processes
     * and the files given to it live there; an agent on the user's machine answers no.
     */
    public static function worksInAgentContainer(): bool;

    /**
     * Whether the driver can remove what the agent leaves, with the copy of the project it works in, when these loose
     * files may be lost. A driver with nothing to remove answers yes.
     *
     * @param  string  $actorId
     * @param  AgentCopy  $copy
     * @param  list<string>  $lostFiles
     * @return CleanUpStatus
     */
    public function canCleanUp(string $actorId, AgentCopy $copy, array $lostFiles = []): CleanUpStatus;

    /**
     * Removes what the agent leaves, once it can.
     *
     * @param  string  $actorId
     * @param  AgentCopy  $copy
     * @param  list<string>  $lostFiles
     *
     * @throws CleanUpRefused with the reasons why it cannot
     */
    public function cleanUp(string $actorId, AgentCopy $copy, array $lostFiles = []): void;

    /**
     * Removes what the agent leaves whatever is lost. Only a user may have it done.
     */
    public function forceCleanUp(string $actorId, AgentCopy $copy): void;
}
