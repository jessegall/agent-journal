<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\StartConversation;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Data\StartConversationData;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\AgentAccountAccess;
use Domain\Core\Inboxes\Contracts\InboxesApi;

#[Handles(StartConversationCommand::class)]
final readonly class StartConversationHandler extends CommandHandler
{
    public function __construct(
        private InboxesApi $inboxes,
        private AgentAccountAccess $access,
        private ActorResolver $actors,
    ) {}

    /**
     * Creates the agent on the account, and the inbox of the one who started it and the agent, and gives back both.
     */
    public function handle(Account $account, Actor $actor, StartConversationData $data): StartedConversationData
    {
        $this->access->assertMayStart($account);

        $owner = $this->ownerFor($actor);
        $agent = Agent::create($account, $data->agent, new Some($owner->actorId()));

        return StartedConversationData::from([
            'agentActorId' => $agent->actor_id,
            'inbox' => $this->inboxes->createFor($owner, $data->label, [$actor, $agent]),
        ]);
    }

    /**
     * The person a new chat is for: the one who starts it, or the person an agent works for when an agent starts it.
     */
    private function ownerFor(Actor $actor): Actor
    {
        $owner = Agent::query()->where('actor_id', $actor->actorId())->option()
            ->flatMap(static fn (Agent $agent): Option => Option::fromValue($agent->owner_actor_id));

        return $owner->map($this->actors->actorOf(...))->getOrElse($actor);
    }
}
