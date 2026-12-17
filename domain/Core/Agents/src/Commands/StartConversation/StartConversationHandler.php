<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\StartConversation;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\Commands\Concerns\CreatesAgents;
use Domain\Core\Agents\Data\StartConversationData;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Generator;

#[Handles(StartConversationCommand::class)]
final readonly class StartConversationHandler extends CommandHandler
{
    use CreatesAgents;

    public function __construct(private ActorsApi $actors, private InboxesApi $inboxes) {}

    /**
     * Creates the agent's actor, the agent on the account with its name, and the inbox of the one who started it and the
     * agent, and gives back the agent's actor and the inbox.
     *
     * @param  Account  $account
     * @param  Actor  $actor
     * @param  StartConversationData  $data
     * @return Generator<int, PushRootStatesCommand, mixed, StartedConversationData>
     */
    public function handle(Account $account, Actor $actor, StartConversationData $data): Generator
    {
        $agent = $this->createAgentWithActor($this->actors, $account, $data->agent);
        $participant = $this->actors->findOrFail($agent->actor_id);
        $inboxData = CreateInboxData::from(['label' => $data->label]);
        $inbox = $this->inboxes->create($inboxData, [$actor, $participant]);

        yield new PushRootStatesCommand($agent->actor_id);

        return StartedConversationData::from(['agentActorId' => $agent->actor_id, 'inboxId' => $inbox->id]);
    }
}
