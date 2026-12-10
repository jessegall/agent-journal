<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use PhpOption\Option;

/**
 * How an actor's program runs: the driver key, the account, the model and the folder it works in.
 */
final readonly class SessionSettings
{
    /**
     * @param  Option<string>  $accountId  the account whose login the program runs with; none for none
     */
    public function __construct(
        public string $driver,
        public Option $accountId,
        public string $model,
        public string $workingDirectory,
        public string $subject = '',
    ) {}
}
