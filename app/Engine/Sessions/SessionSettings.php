<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Docker\Dtos\Mount;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;

/**
 * How an actor's program runs: the driver key, the account, the model and the folder it works in.
 */
final readonly class SessionSettings
{
    /**
     * @param  list<Mount>  $mounts  folders the agent's container holds besides its own, such as the files given to it
     * @param  string  $accountId  the account whose login the program runs with
     * @param  DriverModel  $model
     * @param  DriverEffort  $effort  how hard the model thinks
     * @param  string  $workingFolder
     * @param  string  $subject
     * @param  class-string<Driver>  $driver
     */
    public function __construct(
        public string $driver,
        public string $accountId,
        public DriverModel $model,
        public DriverEffort $effort,
        public string $workingFolder,
        public string $subject = '',
        public array $mounts = [],
    ) {}
}
