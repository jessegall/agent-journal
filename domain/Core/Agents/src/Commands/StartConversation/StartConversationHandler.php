<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\StartConversation;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Core\Agents\Data\StartConversationData;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\AgentAccountAccess;
use Domain\Core\Inboxes\Contracts\InboxesApi;

#[Handles(StartConversationCommand::class)]
final readonly class StartConversationHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes, private AgentAccountAccess $access) {}

    /**
     * Creates the agent on the account, and the inbox of the one who started it and the agent, and gives back both.
     */
    public function handle(Account $account, Actor $actor, StartConversationData $data): StartedConversationData
    {
        $this->access->assertMayStart($account);

        $agent = Agent::create($account, $data->agent);

        return StartedConversationData::from([
            'agentActorId' => $agent->actor_id,
            'inbox' => $this->inboxes->create(label: $data->label, members: [$actor, $agent]),
        ]);
    }
}
