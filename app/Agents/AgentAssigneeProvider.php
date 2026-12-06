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
use App\Support\Lifecycle\AgentLockService;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Agents as holders of work: any agent that is not retired may receive work, whether or not it runs now, and every
 * signed-in actor may see agents' names, retired ones included, so earlier holders keep their name.
 */
final readonly class AgentAssigneeProvider implements AssigneeProvider
{
    public function __construct(
        private CurrentActor $actors,
        private AgentLockService $lifecycle,
        #[Resolver]
        private AgentResolver $agentResolver,
    ) {}

    /**
     * @throws AssigneeUnavailable
     */
    public function requireEligible(AssigneeIdentity $recipient): Assignee
    {
        $this->actors->actor();

        try {
            return $this->lifecycle->lockShared($recipient->id);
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
            return $this->lifecycle->lockExclusiveActive($recipient->id);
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

        $agents = $this->agentResolver->oldestFirstAmong($ids)->many()->resolve();

        return array_values($agents->map(fn (Agent $agent) => self::nameOf($agent))->all());
    }

    /**
     * @return CursorPage<AssigneeName>
     */
    public function eligible(IdListPage $page): CursorPage
    {
        $this->actors->actor();

        $agents = Agent::query()->unretired()
            ->when($page->afterId !== null, fn ($query) => $query->where('id', '>', $page->afterId))
            ->oldestFirst()
            ->limit($page->limit + 1)
            ->get();

        $shown = $agents->take($page->limit);

        $names = array_values($shown->map(fn (Agent $agent) => self::nameOf($agent))->all());

        return new CursorPage($names, $agents->count() > $page->limit ? $shown->last()?->id : null);
    }

    private static function nameOf(Agent $agent): AssigneeName
    {
        return new AssigneeName(AssigneeIdentity::of($agent), $agent->name);
    }
}
