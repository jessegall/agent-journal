<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\StartConversation;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Inboxes\Contracts\InboxesApi;

#[Handles(StartConversationCommand::class)]
final readonly class StartConversationHandler extends CommandHandler
{
    public function __construct(
        private InboxesApi $inboxes,
        private ActorResolver $actors,
        private CommandBus $commands,
    ) {}

    /**
     * Creates the agent on the account, and the inbox of the one who started it and the agent, and gives back both.
     */
    public function handle(StartConversationCommand $command, Actor $actor): StartedConversationData
    {
        $data = $command->data;
        $agent = $this->commands->dispatch(new CreateAgentCommand($command->accountId, $data->agent));
        $owner = $this->actors->actorOf($agent->ownerActorId->get());

        return StartedConversationData::from([
            'agentActorId' => $agent->actorId,
            'inbox' => $this->inboxes->createFor($owner, $data->label, [$actor, $agent]),
        ]);
    }
}
