<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Drivers\Contracts\Driver;
use PhpOption\Option;

/**
 * How an actor's program runs: the driver key, the account, the model and the folder it works in.
 */
final readonly class SessionSettings
{
    /**
     * @param  Option<string>  $accountId  the account whose login the program runs with; none for none
     * @param  Option<string>  $effort  how hard the model thinks; none for the program's own
     * @param  class-string<Driver>  $driver
     */
    public function __construct(
        public string $driver,
        public Option $accountId,
        public string $model,
        public Option $effort,
        public string $workingDirectory,
        public string $subject = '',
    ) {}
}
