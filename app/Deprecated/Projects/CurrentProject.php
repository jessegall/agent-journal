<?php

declare(strict_types=1);

namespace App\Deprecated\Projects;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Agents\Models\Agent;
use App\Deprecated\Projects\Contracts\CurrentProject as CurrentProjectContract;
use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\Support\IdList;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The one place this request's project selection is kept and answered, by who acts and by the stack target pinned.
 *
 * @deprecated
 */
#[Scoped]
final class CurrentProject implements CurrentProjectContract
{
    /**
     * The selection the browser chose, installed by the web middleware.
     *
     * @var Option<ProjectSelection>
     */
    private Option $selected;

    /**
     * The selection the journal holds while it works for one stack target or walks a share.
     *
     * @var Option<ProjectSelection>
     */
    private Option $pinned;

    /**
     * Each agent's project, read once per request.
     *
     * @var array<string, ProjectOwner>
     */
    private array $agentProjects = [];

    public function __construct(private readonly CurrentActor $actors)
    {
        $this->selected = None::create();
        $this->pinned = None::create();
    }

    public function selection(): ProjectSelection
    {
        if ($this->pinned->isDefined()) {
            return $this->pinned->get();
        }

        if (! $this->actors->hasActor()) {
            return ProjectSelection::none();
        }

        $actor = $this->actors->actor();

        if ($this->actors->authority()->canUseAgentProject()) {
            return $this->selectionForAgent($actor->id);
        }

        if ($this->actors->authority()->canUseEveryProject()) {
            return ProjectSelection::all();
        }

        if ($this->actors->authority()->isOwner()) {
            return $this->selected->getOrElse(ProjectSelection::all());
        }

        return ProjectSelection::none();
    }

    /**
     * Installs the browser's choice for the rest of the request; only an owner's reads follow it.
     */
    public function select(ProjectSelection $selection): void
    {
        $this->selected = new Some($selection);
    }

    /**
     * Runs the work under the target agent's project, such as a state's listener or a tick, whoever acts.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function forTarget(StackTarget $target, Closure $work): mixed
    {
        return $this->within($this->selectionForAgent($target->agentId), $work);
    }

    /**
     * Reads the project of every target's agent in one query, so work run for each of them after reads no agent again.
     *
     * @param  list<StackTarget>  $targets
     */
    public function knowProjectsOf(array $targets): void
    {
        $targetAgentIds = array_map(fn (StackTarget $target) => $target->agentId, $targets);

        $unreadAgentIds = collect($targetAgentIds)->reject(fn (string $agentId) => array_key_exists($agentId, $this->agentProjects))->all();

        $agentIds = array_unique($unreadAgentIds);

        $unknown = array_values($agentIds);

        if ($this->hasUnknownProjects($unknown)) {
            $this->agentProjects = [
                ...$this->agentProjects,
                ...self::projectsOfAgents($unknown),
            ];
        }
    }

    /**
     * Runs the work under the selection and gives the earlier one back afterwards, also when the work throws.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function within(ProjectSelection $selection, Closure $work): mixed
    {
        $previousPinned = $this->pinned;
        $this->pinned = new Some($selection);

        try {
            return $work();
        } finally {
            $this->pinned = $previousPinned;
        }
    }

    private function selectionForAgent(string $agentId): ProjectSelection
    {
        $owner = $this->projectOf($agentId);

        if ($owner->isGlobal()) {
            return ProjectSelection::forUnassignedAgent($agentId);
        }

        return ProjectSelection::reachableFrom($owner);
    }

    private function projectOf(string $agentId): ProjectOwner
    {
        if (! $this->hasAgentProject($agentId)) {
            $this->agentProjects[$agentId] = AgentResolver::one($agentId)->resolve()->projectOwner();
        }

        return $this->agentProjects[$agentId];
    }

    /**
     * The project each of these agents works in, read in one query.
     *
     * @param  string|list<string>  ...$ids
     * @return array<string, ProjectOwner>
     */
    private static function projectsOfAgents(array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        $agents = AgentResolver::collection($flatIds)->resolve();

        return $agents->mapWithKeys(static fn (Agent $agent) => [$agent->id => $agent->projectOwner()])->all();
    }

    /** @phpstan-assert-if-true !array{} $unknown */
    private function hasUnknownProjects(mixed $unknown): bool
    {
        return $unknown !== [];
    }

    private function hasAgentProject(string $agentId): bool
    {
        return array_key_exists($agentId, $this->agentProjects);
    }
}
