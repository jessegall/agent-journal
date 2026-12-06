<?php

declare(strict_types=1);

namespace App\Sessions\Commands\ReserveSession;

use App\Drivers\DriverKey;
use App\Sessions\SessionCommand;

/**
 * Makes a session of the agent on the driver and account with its policy frozen and no stack yet, and gives its id;
 * only the opening of a session runs it.
 *
 * @extends SessionCommand<string>
 */
final readonly class ReserveSessionCommand extends SessionCommand
{
    public function __construct(
        public string $agentId,
        public DriverKey $driver,
        public string $accountId,
        public string $model,
        public string $effort,
    ) {}
}
