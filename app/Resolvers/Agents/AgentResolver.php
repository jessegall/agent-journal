<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\Agent;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\Models\Project;
use App\Resolvers\Agents\Generated\AgentResolverMakers;
use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\IdListPage;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecords;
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
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<Agent>
 *
 * @method static AgentResolver<Agent> & RecordResolver<Agent> oneById(string $id)
 * @method static AgentResolver<Option<Agent>> & OptionResolver<Agent> optionalById(string $id)
 * @method static AgentResolver<Collection<int, Agent>> & CollectionResolver<Agent> manyById(string ...$ids)
 * @method static AgentResolver<LengthAwarePaginator<int, Agent>> & PaginatorResolver<Agent> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecords<Agent, AgentResolver<Agent> & RecordResolver<Agent>, AgentResolver<Option<Agent>> & OptionResolver<Agent>, AgentResolver<Collection<int, Agent>> & CollectionResolver<Agent>, AgentResolver<LengthAwarePaginator<int, Agent>> & PaginatorResolver<Agent>> forSettings(string $id)
 * @method static ScopedRecords<Agent, AgentResolver<Agent> & RecordResolver<Agent>, AgentResolver<Option<Agent>> & OptionResolver<Agent>, AgentResolver<Collection<int, Agent>> & CollectionResolver<Agent>, AgentResolver<LengthAwarePaginator<int, Agent>> & PaginatorResolver<Agent>> forFolderChange(string $id)
 * @method static AgentResolver<string|null> projectOf(string $id)
 * @method static AgentResolver<list<Agent>> subagentsOf(string $id)
 * @method static AgentResolver<array<string, ProjectOwner>> projectOwnersOf(list<string> $ids)
 * @method static AgentResolver<list<Agent>> listedChildrenOf(Agent $parent)
 * @method static AgentResolver<LengthAwarePaginator<int, Agent>> listedInProject(string $projectId, int $page)
 * @method static AgentResolver<list<Agent>> workingIn(string $projectId)
 * @method static AgentResolver<LengthAwarePaginator<int, Agent>> listedOutsideProject(string $projectId, int $page)
 * @method static AgentResolver<list<string>> namesOf(list<string> $ids)
 * @method static ScopedRecords<Agent, AgentResolver<Agent> & RecordResolver<Agent>, AgentResolver<Option<Agent>> & OptionResolver<Agent>, AgentResolver<Collection<int, Agent>> & CollectionResolver<Agent>, AgentResolver<LengthAwarePaginator<int, Agent>> & PaginatorResolver<Agent>> unretired(string $id)
 * @method static ScopedRecords<Agent, AgentResolver<Agent> & RecordResolver<Agent>, AgentResolver<Option<Agent>> & OptionResolver<Agent>, AgentResolver<Collection<int, Agent>> & CollectionResolver<Agent>, AgentResolver<LengthAwarePaginator<int, Agent>> & PaginatorResolver<Agent>> oldestFirstAmong(list<string> $ids)
 * @method static AgentResolver<list<string>> childIdsOf(string $agentId)
 * @method static AgentResolver<array<string, string>> namesById(list<string> $ids)
 * @method static ScopedRecords<Agent, AgentResolver<Agent> & RecordResolver<Agent>, AgentResolver<Option<Agent>> & OptionResolver<Agent>, AgentResolver<Collection<int, Agent>> & CollectionResolver<Agent>, AgentResolver<LengthAwarePaginator<int, Agent>> & PaginatorResolver<Agent>> holdingDefaultInbox(string $inboxId)
 * @method static ScopedRecords<Agent, AgentResolver<Agent> & RecordResolver<Agent>, AgentResolver<Option<Agent>> & OptionResolver<Agent>, AgentResolver<Collection<int, Agent>> & CollectionResolver<Agent>, AgentResolver<LengthAwarePaginator<int, Agent>> & PaginatorResolver<Agent>> unretiredOnPage(IdListPage $page)
 */
class AgentResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use AgentResolverMakers<T>
     */
    use AgentResolverMakers;

    /**
     * The most agents a removed project moves out at once.
     */
    private const int PROJECT_AGENT_LIMIT = 500;

    /**
     * The most children of one agent a read lists.
     */
    private const int CHILD_LIMIT = 100;

    private const int PROJECT_LIST_MAXIMUM = 100;

    /**
     * The agent of this id, locked until the transaction ends while the owner sets its dispatch rights.
     *
     * @return ScopedRecords<Agent, AgentResolver<Agent> & RecordResolver<Agent>, AgentResolver<Option<Agent>> & OptionResolver<Agent>, AgentResolver<Collection<int, Agent>> & CollectionResolver<Agent>, AgentResolver<LengthAwarePaginator<int, Agent>> & PaginatorResolver<Agent>>
     */
    protected static function scopeForSettings(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($id));
    }

    /**
     * The agent of this id, locked until the transaction ends while its folder changes.
     *
     * @return ScopedRecords<Agent, AgentResolver<Agent> & RecordResolver<Agent>, AgentResolver<Option<Agent>> & OptionResolver<Agent>, AgentResolver<Collection<int, Agent>> & CollectionResolver<Agent>, AgentResolver<LengthAwarePaginator<int, Agent>> & PaginatorResolver<Agent>>
     */
    protected static function scopeForFolderChange(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($id));
    }

    /**
     * The project the agent of this id works in now, or none.
     *
     * @return AgentResolver<string|null>
     */
    protected static function scopeProjectOf(string $id): self
    {
        return new self(static fn (JournalBuilder $query) => self::readProjectOf($query, $id));
    }

    /**
     * @param  JournalBuilder<Agent>  $query
     */
    private static function readProjectOf(JournalBuilder $query, string $id): string|null
    {
        return $query->whereKey($id)->value('project_id');
    }

    /**
     * The subagents the agent started that are not deleted, newest first, at most SUBAGENT_LIST_MAXIMUM of them.
     *
     * @return AgentResolver<list<Agent>>
     */
    protected static function scopeSubagentsOf(string $id): self
    {
        return new self(static fn (JournalBuilder $query) => self::readSubagentsOf($query, $id));
    }

    /**
     * @param  JournalBuilder<Agent>  $query
     * @return list<Agent>
     */
    private static function readSubagentsOf(JournalBuilder $query, string $id): array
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
    protected static function scopeProjectOwnersOf(array $ids): self
    {
        return new self(static fn (JournalBuilder $query) => self::readProjectOwnersOf($query, $ids));
    }

    /**
     * @param  JournalBuilder<Agent>  $query
     * @param  list<string>  $ids
     * @return array<string, ProjectOwner>
     */
    private static function readProjectOwnersOf(JournalBuilder $query, array $ids): array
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
    protected static function scopeListedChildrenOf(Agent $parent): self
    {
        return new self(static fn (JournalBuilder $query) => self::readListedChildrenOf($query, $parent));
    }

    /**
     * @param  JournalBuilder<Agent>  $query
     * @return list<Agent>
     */
    private static function readListedChildrenOf(JournalBuilder $query, Agent $parent): array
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
    protected static function scopeListedInProject(string $projectId, int $page): self
    {
        return new self(static fn (JournalBuilder $query) => self::readListedInProject($query, $projectId, $page));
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
     * The agents that work in the project now.
     *
     * @return AgentResolver<list<Agent>>
     */
    protected static function scopeWorkingIn(string $projectId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readWorkingIn($query, $projectId));
    }

    /**
     * @param  JournalBuilder<Agent>  $query
     * @return list<Agent>
     */
    private static function readWorkingIn(JournalBuilder $query, string $projectId): array
    {
        return array_values($query->workingIn($projectId)->limit(self::PROJECT_AGENT_LIMIT)->get()->all());
    }

    /**
     * One page of the agents that work in another project or in none, for the owner to grant the project.
     *
     * @return AgentResolver<LengthAwarePaginator<int, Agent>>
     */
    protected static function scopeListedOutsideProject(string $projectId, int $page): self
    {
        return new self(static fn (JournalBuilder $query) => self::readListedOutsideProject($query, $projectId, $page));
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
     * Each agent's name with its id, in id order, in one query; an id with no agent keeps the bare id.
     *
     * @param  list<string>  $ids
     * @return AgentResolver<list<string>>
     */
    protected static function scopeNamesOf(array $ids): self
    {
        return new self(static fn (JournalBuilder $query) => self::readNamesOf($query, $ids));
    }

    /**
     * @param  JournalBuilder<Agent>  $query
     * @param  list<string>  $ids
     * @return list<string>
     */
    private static function readNamesOf(JournalBuilder $query, array $ids): array
    {
        $found = $query->whereKey($ids)->get()->keyBy('id')->all();
        sort($ids, SORT_STRING);

        return array_map(static fn (string $id): string => self::nameWithId($found[$id] ?? null, $id), $ids);
    }

    private static function nameWithId(Agent|null $agent, string $id): string
    {
        if ($agent === null) {
            return $id;
        }

        return "{$agent->name} ({$id})";
    }

    /**
     * The agent when it is not retired.
     *
     * @return ScopedRecords<Agent, AgentResolver<Agent> & RecordResolver<Agent>, AgentResolver<Option<Agent>> & OptionResolver<Agent>, AgentResolver<Collection<int, Agent>> & CollectionResolver<Agent>, AgentResolver<LengthAwarePaginator<int, Agent>> & PaginatorResolver<Agent>>
     */
    protected static function scopeUnretired(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($id)->unretired());
    }

    /**
     * These agents, oldest first.
     *
     * @param  list<string>  $ids
     * @return ScopedRecords<Agent, AgentResolver<Agent> & RecordResolver<Agent>, AgentResolver<Option<Agent>> & OptionResolver<Agent>, AgentResolver<Collection<int, Agent>> & CollectionResolver<Agent>, AgentResolver<LengthAwarePaginator<int, Agent>> & PaginatorResolver<Agent>>
     */
    protected static function scopeOldestFirstAmong(array $ids): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($ids)->oldestFirst());
    }

    /**
     * The ids of the agent's children.
     *
     * @return AgentResolver<list<string>>
     */
    protected static function scopeChildIdsOf(string $agentId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readChildIdsOf($query, $agentId));
    }

    /**
     * @param  JournalBuilder<Agent>  $query
     * @return list<string>
     */
    private static function readChildIdsOf(JournalBuilder $query, string $agentId): array
    {
        $childIds = $query->childrenOf([$agentId])->pluck('id')->all();

        return self::idsOf($childIds);
    }

    /**
     * The names of these agents, by agent id.
     *
     * @param  list<string>  $ids
     * @return AgentResolver<array<string, string>>
     */
    protected static function scopeNamesById(array $ids): self
    {
        return new self(static fn (JournalBuilder $query) => self::readNamesById($query, $ids));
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
     * @return ScopedRecords<Agent, AgentResolver<Agent> & RecordResolver<Agent>, AgentResolver<Option<Agent>> & OptionResolver<Agent>, AgentResolver<Collection<int, Agent>> & CollectionResolver<Agent>, AgentResolver<LengthAwarePaginator<int, Agent>> & PaginatorResolver<Agent>>
     */
    protected static function scopeHoldingDefaultInbox(string $inboxId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->holdingDefaultInbox($inboxId));
    }

    /**
     * The agents not retired on this id page, oldest first.
     *
     * @return ScopedRecords<Agent, AgentResolver<Agent> & RecordResolver<Agent>, AgentResolver<Option<Agent>> & OptionResolver<Agent>, AgentResolver<Collection<int, Agent>> & CollectionResolver<Agent>, AgentResolver<LengthAwarePaginator<int, Agent>> & PaginatorResolver<Agent>>
     */
    protected static function scopeUnretiredOnPage(IdListPage $page): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->unretired()->oldestFirst()->onIdPage($page));
    }
}
