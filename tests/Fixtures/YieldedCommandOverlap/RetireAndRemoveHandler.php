<?php

declare(strict_types=1);

namespace Tests\Fixtures\YieldedCommandOverlap;

use App\Agents\Commands\RetireAgent\RetireAgentCommand;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Commands\RemoveInboxMembers\RemoveInboxMembersCommand;
use Generator;

/**
 * Retires an agent and also removes it from its inbox, which retiring already does.
 */
#[Atomic]
final readonly class RetireAndRemoveHandler implements CommandHandler
{
    /**
     * @return Generator<int, RetireAgentCommand|RemoveInboxMembersCommand, mixed, void>
     */
    public function handle(RetireAndRemoveCommand $command): Generator
    {
        yield new RetireAgentCommand($command->agentId);
        yield new RemoveInboxMembersCommand($command->inboxId, [$command->actor()]);
    }
}
