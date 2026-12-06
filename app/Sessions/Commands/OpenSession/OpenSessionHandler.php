<?php

declare(strict_types=1);

namespace App\Sessions\Commands\OpenSession;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Sessions\Commands\OpenSessionStack\OpenSessionStackCommand;
use App\Sessions\Commands\ReserveSession\ReserveSessionCommand;
use Generator;

/**
 * Makes the agent's session and opens its stack, so the session can act.
 */
#[AtomicChildren('A session opens only together with the making of it.')]
final readonly class OpenSessionHandler implements CommandHandler
{
    /**
     * @return Generator<int, ReserveSessionCommand|OpenSessionStackCommand, mixed, string>
     */
    public function handle(OpenSessionCommand $command): Generator
    {
        $sessionId = yield from Child::result(new ReserveSessionCommand($command->agentId, $command->runtime));
        yield new OpenSessionStackCommand($sessionId);

        return $sessionId;
    }
}
