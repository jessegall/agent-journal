<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Docker\Dto\Mount;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * How an actor's driver runs: the driver key, the account, the model and the folder it works in.
 */
final readonly class SessionSettings
{
    /**
     * @param  list<Mount>  $mounts  folders the agent's container holds besides its own, such as the files given to it
     * @param  string  $accountId  the account whose login the driver runs with
     * @param  DriverModel  $model
     * @param  DriverEffort  $effort  how hard the model thinks
     * @param  string  $workingFolder
     * @param  string  $recordId  the record the run works for
     * @param  class-string<Driver>  $driver
     * @param  Option<string>  $folderKey  what the source of the working folder calls it
     * @param  bool  $hasDriverTools  whether the driver works with its own tools for files and commands
     * @param  int  $compactWindow  how many tokens its context holds before it is compacted; 0 leaves it to the driver
     * @param  list<string>  $addedSubjects  what the turn counts for beside the record, from its start
     * @param  list<string>  $gitServers  the Git servers the turn reaches through the journal, beside GitHub
     */
    public function __construct(
        public string $driver,
        public string $accountId,
        public DriverModel $model,
        public DriverEffort $effort,
        public string $workingFolder,
        public string $recordId,
        public array $mounts = [],
        public bool $hasDriverTools = true,
        public Option $folderKey = new None(),
        public int $compactWindow = 0,
        public array $addedSubjects = [],
        public array $gitServers = [],
    ) {}

    /**
     * The same settings on another driver, account, model and effort.
     *
     * @param  class-string<Driver>  $driver
     * @param  string  $accountId
     * @param  DriverModel  $model
     * @param  DriverEffort  $effort
     * @return self
     */
    public function on(string $driver, string $accountId, DriverModel $model, DriverEffort $effort): self
    {
        return clone ($this, [
            'driver' => $driver,
            'accountId' => $accountId,
            'model' => $model,
            'effort' => $effort,
        ]);
    }

    /**
     * The same settings for a turn whose Git reaches these servers through the journal.
     *
     * @param  list<string>  $servers
     * @return self
     */
    public function reaching(array $servers): self
    {
        return clone ($this, ['gitServers' => $servers]);
    }

    /**
     * The same settings for a turn that counts for these subjects too.
     *
     * @param  list<string>  $subjects
     * @return self
     */
    public function countingFor(array $subjects): self
    {
        return clone ($this, ['addedSubjects' => $subjects]);
    }
}
