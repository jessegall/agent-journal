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
use Domain\JournalLinks\Dto\InviteHost;
use Domain\JournalLinks\Models\JournalInvite;

/**
 * Who the chat of an invite is for here: the user who made the invite, or the one the agent works for who made it.
 */
final readonly class InviteHosts
{
    public function __construct(private UserReader $users, private AgentsApi $agents) {}

    /**
     * The owner of the chat and who takes part with them; none when who made the invite is gone.
     *
     * @param  JournalInvite  $invite
     * @return Option<InviteHost>
     */
    public function of(JournalInvite $invite): Option
    {
        foreach ($this->users->among([$invite->actor_id]) as $user) {
            return new Some(new InviteHost($user, [$user]));
        }

        foreach ($this->agents->findMany(AgentFilters::forActors([$invite->actor_id])->undismissed()) as $agent) {
            return $this->hostOf($agent);
        }

        return None::create();
    }

    /**
     * The user the agent works for, with the agent; none for an agent that works for nobody.
     *
     * @param  AgentContract  $agent
     * @return Option<InviteHost>
     */
    private function hostOf(AgentContract $agent): Option
    {
        return $agent->ownerActorId
            ->flatMap(fn (string $ownerId): Option => Option::fromArraysValue($this->users->among([$ownerId]), 0))
            ->map(static fn (Actor $owner): InviteHost => new InviteHost($owner, [$owner, $agent]));
    }
}
