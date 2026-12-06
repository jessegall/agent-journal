<?php

declare(strict_types=1);

namespace App\Sessions\Commands\OpenSession;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Commands\ReserveSession\ReserveSessionCommand;
use App\Sessions\States\Support\SessionStateLifecycle;
use Generator;

/**
 * Makes the agent's session and opens its stack, so the session can act.
 */
#[AtomicChildren('A session opens only together with the making of it.')]
final readonly class OpenSessionHandler implements CommandHandler
{
    public function __construct(private SessionStateLifecycle $states) {}

    /**
     * @return Generator<int, ReserveSessionCommand, mixed, string>
     */
    public function handle(OpenSessionCommand $command): Generator
    {
        $sessionId = yield from Child::result(new ReserveSessionCommand(
            $command->agentId,
            $command->driver,
            $command->accountId,
            $command->model,
            $command->effort,
        ));

        $this->states->open(AgentSessionResolver::one($sessionId)->resolve()->target);

        return $sessionId;
    }
}
