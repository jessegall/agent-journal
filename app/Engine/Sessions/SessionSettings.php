<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Docker\Dtos\Mount;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use PhpOption\Option;

/**
 * How an actor's program runs: the driver key, the account, the model and the folder it works in.
 */
final readonly class SessionSettings
{
    /**
     * @param  list<Mount>  $mounts  folders the agent's container holds besides its own, such as the files given to it
     * @param  Option<string>  $accountId  the account whose login the program runs with; none for none
     * @param  Option<DriverEffort>  $effort  how hard the model thinks; none for the program's own
     * @param  class-string<Driver>  $driver
     */
    public function __construct(
        public string $driver,
        public Option $accountId,
        public DriverModel $model,
        public Option $effort,
        public string $workingFolder,
        public string $subject = '',
        public array $mounts = [],
    ) {}
}
