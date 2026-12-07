<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\Agent;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\Models\Project;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\JournalBuilder;
use App\Support\IdListPage;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\None;
use PhpOption\Option;

/**
 * The Agent records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Agent>
 */
class AgentResolver extends ModelResolver
{
    /**
     * @return class-string<Agent>
     */
    public static function modelClass(): string
    {
        return Agent::class;
    }

    /**
     * The Agent of the id; a missing one is refused by name.
     *
     * @return AgentResolver<Agent>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Agent of the id, or none.
     *
     * @return AgentResolver<Option<Agent>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Agent of the ids, in key order; a missing one is refused by name.
     *
     * @return AgentResolver<Collection<int, Agent>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The most children of one agent a read lists.
     */
    private const int CHILD_LIMIT = 100;

    private const int PROJECT_LIST_MAXIMUM = 100;

    /**
     * The agent that holds the restart.
     *
     * @return ScopedRecordSelection<Agent>
     */
    public static function holdingRestart(string $restartId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->holdingRestart($restartId));
    }

    /**
     * The agents that hold any of these restarts, with their restarts.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<Agent>
     */
    public static function holdingRestarts(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->holdingRestarts($ids)->with('restarts'));
    }

    /** @return ScopedRecordSelection<Agent> */
    public static function scriptEditorFor(string $source, string $owner): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->editingScript($source, $owner)
            ->with('currentScriptEditorBinding'));
    }

    /** @return ScopedRecordSelection<Agent> */
    public static function scriptEditorIn(string $inbox): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->holdingEditorInbox($inbox));
    }

    /** @return ScopedRecordSelection<Agent> */
    public static function dueScriptEditors(CarbonImmutable $now, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->dueScriptEditor($now)
            ->with('currentScriptEditorBinding')
            ->limit($limit));
    }

    /**
     * The agents whose focus is on any of these records, with their focus.
     *
     * @param  list<RecordIdentity>  $records
     * @return ScopedRecordSelection<Agent>
     */
    public static function focusedOnAnyOf(array $records): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->focusedOnAnyOf($records)->with('focus'));
    }

    /**
     * The subagents the agent started that are not deleted, newest first, at most SUBAGENT_LIST_MAXIMUM of them.
     *
     * @return AgentResolver<list<Agent>>
     */
    public static function subagentsFor(string $id): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readSubagentsFor($query, $id));
    }

    /**
     * @param  JournalBuilder<Agent>  $query
     * @return list<Agent>
     */
    private static function readSubagentsFor(JournalBuilder $query, string $id): array
    {
        $subagents = $query
            ->childrenOf([$id])
            ->notDeleted()
            ->withListItemRelations()
            ->lastWorkedFirst()
            ->limit(Agent::SUBAGENT_LIST_MAXIMUM)
            ->get()
            ->all();

        return array_values($subagents);
    }

    /**
     * The project owner of each of these agents, by agent id, in one query; an agent with no row is left out.
     *
     * @param  list<string>  $ids
     * @return AgentResolver<array<string, ProjectOwner>>
     */
    public static function projectOwnersFor(array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readProjectOwnersFor($query, $ids));
    }

    /**
     * @param  JournalBuilder<Agent>  $query
     * @param  list<string>  $ids
     * @return array<string, ProjectOwner>
     */
    private static function readProjectOwnersFor(JournalBuilder $query, array $ids): array
    {
        return $query
            ->whereKey($ids)
            ->limit(count($ids))
            ->get()
            ->mapWithKeys(fn (Agent $agent) => [$agent->id => $agent->projectOwner()])
            ->all();
    }

    /**
     * The parent's listed children, oldest first, with their own listed children counted.
     *
     * @return AgentResolver<list<Agent>>
     */
    public static function listedChildrenFor(Agent $parent): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readListedChildrenFor($query, $parent));
    }

    /**
     * @param  JournalBuilder<Agent>  $query
     * @return list<Agent>
     */
    private static function readListedChildrenFor(JournalBuilder $query, Agent $parent): array
    {
        $children = $query->childrenOf([$parent->id])->notDeleted()
            ->withCount(['children' => self::shownChildren(...)])
            ->byCreatedAt()->limit(self::CHILD_LIMIT)->get();

        return array_values($children->all());
    }

    /**
     * One page of the agents listed with the project.
     *
     * @return AgentResolver<LengthAwarePaginator<int, Agent>>
     */
    public static function listedInProject(string $projectId, int $page): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readListedInProject($query, $projectId, $page));
    }

    /**
     * @param  JournalBuilder<Agent>  $query
     * @return LengthAwarePaginator<int, Agent>
     */
    private static function readListedInProject(
        JournalBuilder $query,
        string $projectId,
        int $page,
    ): LengthAwarePaginator {
        $query = $query->listedWithProject($projectId)->with('projectRecords');

        return self::listedPage($query, $page);
    }

    /**
     * One page of the agents that work in another project or in none, for the owner to grant the project.
     *
     * @return AgentResolver<LengthAwarePaginator<int, Agent>>
     */
    public static function listedOutsideProject(string $projectId, int $page): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readListedOutsideProject($query, $projectId, $page));
    }

    /**
     * @param  JournalBuilder<Agent>  $query
     * @return LengthAwarePaginator<int, Agent>
     */
    private static function readListedOutsideProject(
        JournalBuilder $query,
        string $projectId,
        int $page,
    ): LengthAwarePaginator {
        return self::listedPage($query->outsideProject($projectId), $page);
    }

    /**
     * @param  Builder<Agent>  $query
     * @return LengthAwarePaginator<int, Agent>
     */
    private static function listedPage(Builder $query, int $page): LengthAwarePaginator
    {
        $query->unretired()->with('project')->byCreatedAt();
        $total = $query->count();
        $last = max(1, (int) ceil($total / self::PROJECT_LIST_MAXIMUM));

        return $query->paginate(self::PROJECT_LIST_MAXIMUM, page: min($page, $last), total: $total);
    }

    /**
     * The children a list counts: those not deleted.
     *
     * @param  Builder<Agent>  $query
     */
    private static function shownChildren(Builder $query): void
    {
        $query->notDeleted();
    }

    /**
     * The agent when it is not retired.
     *
     * @return ScopedRecordSelection<Agent>
     */
    public static function unretiredWithId(string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($id)->unretired());
    }

    /**
     * These agents, oldest first.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<Agent>
     */
    public static function oldestFirstAmong(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($ids)->oldestFirst());
    }

    /**
     * The names of these agents, by agent id.
     *
     * @param  list<string>  $ids
     * @return AgentResolver<array<string, string>>
     */
    public static function namesById(array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readNamesById($query, $ids));
    }

    /**
     * @param  JournalBuilder<Agent>  $query
     * @param  list<string>  $ids
     * @return array<string, string>
     */
    private static function readNamesById(JournalBuilder $query, array $ids): array
    {
        return $query->whereKey($ids)->limit(count($ids))->pluck('name', 'id')->all();
    }

    /**
     * The agent whose default inbox this is.
     *
     * @return ScopedRecordSelection<Agent>
     */
    public static function holdingDefaultInbox(string $inboxId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->holdingDefaultInbox($inboxId));
    }

    /**
     * The agents not retired on this id page, oldest first.
     *
     * @return ScopedRecordSelection<Agent>
     */
    public static function unretiredOnPage(IdListPage $page): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->unretired()->oldestFirst()->onIdPage($page));
    }
}
