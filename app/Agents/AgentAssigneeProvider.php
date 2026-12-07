<?php

declare(strict_types=1);

namespace App\Agents;

use App\Actors\Contracts\CurrentActor;
use App\Agents\Models\Agent;
use App\Assignments\Contracts\Assignee;
use App\Assignments\Contracts\AssigneeProvider;
use App\Assignments\CursorPage;
use App\Assignments\Exceptions\AssigneeUnavailable;
use App\Resolvers\Agents\AgentResolver;
use App\Sessions\Exceptions\AgentNotAvailable;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Assign\AssigneeName;
use App\Support\IdListPage;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Agents as holders of work: any agent that is not retired may receive work, whether or not it runs now, and every
 * signed-in actor may see agents' names, retired ones included, so earlier holders keep their name.
 */
final readonly class AgentAssigneeProvider implements AssigneeProvider
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AgentResolver $agent,

        // ----------[ Dependencies ]----------

        private CurrentActor $actors,

    ) {}

    /**
     * @throws AssigneeUnavailable
     */
    public function requireEligible(AssigneeIdentity $recipient): Assignee
    {
        $this->actors->actor();

        try {
            $agent = AgentResolver::locking()->one($recipient->id)->resolve();
            $agent->assertNotRetired();

            return $agent;
        } catch (AgentNotAvailable $unavailable) {
            throw AssigneeUnavailable::forActor($recipient, $unavailable);
        }
    }

    /**
     * @throws AssigneeUnavailable
     */
    public function requireExclusive(AssigneeIdentity $recipient): Assignee
    {
        $this->actors->actor();

        try {
            $agent = AgentResolver::locking()->one($recipient->id)->resolve();
            $agent->assertNotRetired();

            return $agent;
        } catch (AgentNotAvailable $unavailable) {
            throw AssigneeUnavailable::forActor($recipient, $unavailable);
        }
    }

    /**
     * @param  list<AssigneeIdentity>  $actors
     * @return list<AssigneeName>
     */
    public function names(array $actors): array
    {
        $this->actors->actor();
        $actorIds = array_map(fn (AssigneeIdentity $actor) => $actor->id, $actors);
        $unique = array_unique($actorIds);
        $ids = array_values($unique);

        $agents = $this->agent->oldestFirstAmong($ids)->many()->resolve();

        return [...$agents->map(fn (Agent $agent) => self::nameOf($agent))];
    }

    /**
     * @return CursorPage<AssigneeName>
     */
    public function eligible(IdListPage $page): CursorPage
    {
        $this->actors->actor();

        $agents = $this->agent->unretiredOnPage($page)->many()->resolve();

        $shown = $agents->take($page->limit);

        $names = [...$shown->map(fn (Agent $agent) => self::nameOf($agent))];

        return new CursorPage($names, $agents->count() > $page->limit ? $shown->last()?->id : null);
    }

    private static function nameOf(Agent $agent): AssigneeName
    {
        return new AssigneeName(AssigneeIdentity::of($agent), $agent->name);
    }
}
