<?php

declare(strict_types=1);

namespace App\Sessions\Commands\OpenSession;

use App\Bus\Attributes\Atomic;
use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Sessions\Commands\OpenSessionStack\OpenSessionStackCommand;
use App\Sessions\Commands\ReserveSession\ReserveSessionCommand;
use App\Support\Data\RecordIdentity;
use Generator;

/**
 * Makes the agent's session and opens its stack, so the session can act.
 */
#[Atomic]
final readonly class OpenSessionHandler implements CommandHandler
{
    /**
     * @return Generator<int, ReserveSessionCommand|OpenSessionStackCommand, mixed, RecordIdentity>
     */
    public function handle(OpenSessionCommand $command): Generator
    {
        $session = yield from Child::result(new ReserveSessionCommand($command->agentId, $command->options));
        yield new OpenSessionStackCommand($session->id);

        return $session;
    }
}
