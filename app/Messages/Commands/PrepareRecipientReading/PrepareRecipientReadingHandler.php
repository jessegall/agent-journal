<?php

declare(strict_types=1);

namespace App\Messages\Commands\PrepareRecipientReading;

use App\Actors\AttentionOrigin;
use App\Actors\Contracts\ActorAttention;
use App\Bus\Contracts\CommandHandler;
use App\States\Contracts\Work\AgentStacks;
use App\States\StartPayloads\InboxReading;
use App\States\StateBuilder;

/**
 * Puts the inbox's reading state on the agent's stack, where a reading state already there receives the message
 * itself, then asks the agent for its attention so an idle agent takes a turn; an agent that runs no session gets
 * neither.
 */
final readonly class PrepareRecipientReadingHandler implements CommandHandler
{
    public function __construct(
        private AgentStacks $stacks,
        private StateBuilder $states,
        private ActorAttention $attention,
    ) {}

    public function handle(PrepareRecipientReadingCommand $command): void
    {
        $state = $this->states->make(new InboxReading($command->inboxId, $command->agent->id));
        $this->stacks->pushFor($command->agent, $state);
        $this->attention->request($command->agent, AttentionOrigin::message($command->messageId));
    }
}
