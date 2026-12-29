<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\JournalLinks\Dto\ChatHost;
use Illuminate\Container\Attributes\Scoped;

/**
 * Who a chat with another journal is for here: the user who made the invite or joined, or the one the agent works for
 * that did.
 */
#[Scoped]
final readonly class ChatHostFinder
{
    public function __construct(private UserReader $users, private AgentsApi $agents) {}

    /**
     * The owner of the chat and who takes part with them; none when the actor is gone.
     *
     * @param  string  $actorId
     * @return Option<ChatHost>
     */
    public function of(string $actorId): Option
    {
        foreach ($this->users->among([$actorId]) as $user) {
            return new Some(new ChatHost($user, [$user]));
        }

        foreach ($this->agents->findMany(AgentFilters::forActors([$actorId])->undismissed()) as $agent) {
            return $this->hostOf($agent);
        }

        return None::create();
    }

    /**
     * The user the agent works for, with the agent; none for an agent that works for nobody.
     *
     * @param  AgentContract  $agent
     * @return Option<ChatHost>
     */
    private function hostOf(AgentContract $agent): Option
    {
        return $agent->ownerActorId
            ->flatMap(fn (string $ownerId): Option => Option::fromArraysValue($this->users->among([$ownerId]), 0))
            ->map(static fn (Actor $owner): ChatHost => new ChatHost($owner, [$owner, $agent]));
    }
}
