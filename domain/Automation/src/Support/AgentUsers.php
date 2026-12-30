<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Records\RecordReference;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationDraft;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\OwnerActorIds;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads which agents set something up, and which user answers for them.
 */
#[Scoped]
final readonly class AgentUsers
{
    public function __construct(
        private ActorResolver $actors,
        private AgentsApi $agents,
        private AgentActorType $agentActors,
        private PlaceAccessRegistry $places,
    ) {}

    /**
     * Whether the actor is an agent, whose user answers for what it sets up.
     */
    public function isAgent(Actor $actor): bool
    {
        return $this->agentActors->includes($actor);
    }

    /**
     * Whether an agent made the draft or changed it, so that its user answers for it.
     */
    public function isDraftOfAgent(AutomationDraft $draft): bool
    {
        return $draft->agent_actor_id->isDefined() || $this->agentActors->includesId($draft->actor_id);
    }

    /**
     * The agents responsible for the definition.
     *
     * @param  Automation  $automation
     * @return list<string>
     */
    public function agentIdsOf(Automation $automation): array
    {
        $makers = array_unique([$automation->actor_id, ...$automation->editor_actor_id]);

        return array_values(array_filter($makers, $this->agentActors->includesId(...)));
    }

    /**
     * Who has to be allowed what the editor sets: the editor, and for an agent also the users who approve it.
     *
     * @param  Actor  $editor
     * @return list<Actor>
     */
    public function editorWithApprovers(Actor $editor): array
    {
        if ($this->agentActors->includes($editor)) {
            return [$editor, ...$this->usersOf($editor)];
        }

        return [$editor];
    }

    /**
     * Whether this user owns each agent responsible for the definition.
     */
    public function isResponsible(Actor $actor, Automation $automation): bool
    {
        $ids = $this->agentIdsOf($automation);

        if ($ids === []) {
            return false;
        }

        $filters = AgentFilters::forActors($ids)->undismissed();
        $owners = $this->agents->findMany($filters, new OwnerActorIds());
        $ownerId = $actor->actorId();

        return count($owners) === count($ids) && array_all($owners, self::isSameOwner(?, $ownerId));
    }

    /**
     * Whether the user the agent works for may write in the chat.
     *
     * @param  Actor  $agent
     * @param  RecordReference  $chat
     * @param  list<string>  $knownWriters  actors verified in the same access check
     * @return bool
     */
    public function mayWriteThroughUser(Actor $agent, RecordReference $chat, array $knownWriters = []): bool
    {
        return array_any(
            $this->usersOf($agent),
            fn (Actor $user): bool => in_array($user->actorId(), $knownWriters, true)
                || $this->places->mayWrite($user, $chat),
        );
    }

    /**
     * The user the agent works for.
     *
     * @param  Actor  $agent
     * @return list<Actor>
     */
    public function usersOf(Actor $agent): array
    {
        $filters = AgentFilters::forActors($agent->actorId());
        $owners = $this->agents->findMany($filters, new OwnerActorIds());

        return array_map($this->actors->actorOf(...), $owners);
    }

    /**
     * Whether the two ids are of one owner.
     */
    private static function isSameOwner(string $id, string $ownerId): bool
    {
        return $id === $ownerId;
    }
}
