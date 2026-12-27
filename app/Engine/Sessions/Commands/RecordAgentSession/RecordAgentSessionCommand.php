<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordAgentSession;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\AgentSessionResource;

/**
 * Stores the provider session an actor's last run on a driver reported, so the next message resumes it.
 *
 * @extends Command<AgentSessionResource>
 */
#[InternalCommand]
final readonly class RecordAgentSessionCommand extends Command
{
    /**
     * @param  string  $agentId
     * @param  class-string<Driver>  $driver
     * @param  string  $providerSessionId
     * @param  string  $runId
     * @param  string  $accountId
     */
    public function __construct(
        #[Target(Actor::class)]
        public string $agentId,
        public string $driver,
        public string $providerSessionId,
        #[Target(DriverRun::class)]
        public string $runId,
        #[Target(Account::class)]
        public string $accountId,
    ) {}
}
