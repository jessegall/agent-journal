<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

/**
 * How an actor's program runs: the driver key, the account, the model and the folder it works in.
 */
final readonly class SessionSettings
{
    public function __construct(
        public string $driver,
        public string $accountId,
        public string $model,
        public string $workingDirectory,
        public string $subject = '',
    ) {}
}
