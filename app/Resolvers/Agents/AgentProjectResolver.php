<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\AgentProject;
use App\Projects\Dtos\ProjectWorkspace;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\ProjectFolder;
use App\Resolvers\Agents\Generated\AgentProjectResolverMakers;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Projects\ProjectFolderResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The AgentProject records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in AgentProjectResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<AgentProject>
 *
 * @method static AgentProjectResolver<AgentProject> & RecordResolver<AgentProject> oneById(string $id)
 * @method static AgentProjectResolver<Option<AgentProject>> & OptionResolver<AgentProject> optionalById(string $id)
 * @method static AgentProjectResolver<Collection<int, AgentProject>> & CollectionResolver<AgentProject> manyById(string ...$ids)
 * @method static AgentProjectResolver<LengthAwarePaginator<int, AgentProject>> & PaginatorResolver<AgentProject> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<AgentProject, AgentProjectResolver<AgentProject> & RecordResolver<AgentProject>, AgentProjectResolver<Option<AgentProject>> & OptionResolver<AgentProject>, AgentProjectResolver<Collection<int, AgentProject>> & CollectionResolver<AgentProject>, AgentProjectResolver<LengthAwarePaginator<int, AgentProject>> & PaginatorResolver<AgentProject>> forAgent(string $agentId)
 * @method static AgentProjectResolver<list<ProjectWorkspace>> desiredWorkspacesFor(string $agentId)
 */
class AgentProjectResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use AgentProjectResolverMakers<T>
     */
    use AgentProjectResolverMakers;

    /**
     * The agent's projects, its main one first, then by when it was given each.
     *
     * @return ScopedRecordSelection<AgentProject, AgentProjectResolver<AgentProject> & RecordResolver<AgentProject>, AgentProjectResolver<Option<AgentProject>> & OptionResolver<AgentProject>, AgentProjectResolver<Collection<int, AgentProject>> & CollectionResolver<AgentProject>, AgentProjectResolver<LengthAwarePaginator<int, AgentProject>> & PaginatorResolver<AgentProject>>
     */
    protected static function scopeForAgent(string $agentId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofAgent($agentId)->mainFirst());
    }

    /**
     * The workspaces the agent's next session works in, the main project's first: every project it was given, each
     * checked ready in its mode in one read; one that is not ready refuses the start by its name. None is scratch.
     *
     * @return AgentProjectResolver<list<ProjectWorkspace>>
     */
    protected static function scopeDesiredWorkspacesFor(string $agentId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readDesiredWorkspacesFor($query, $agentId));
    }

    /**
     * @param  JournalBuilder<AgentProject>  $query
     * @return list<ProjectWorkspace>
     *
     * @throws ProjectFolderRefused naming the first project whose folder is not ready
     */
    private static function readDesiredWorkspacesFor(JournalBuilder $query, string $agentId): array
    {
        $records = array_values($query->ofAgent($agentId)->mainFirst()->get()->all());
        $projectIds = array_map(static fn (AgentProject $record) => $record->project_id, $records);
        $folders = ProjectFolderResolver::readyForProjects($projectIds)->resolve();
        self::assertFoldersReady($projectIds, $folders);

        return array_map(static fn (AgentProject $project) => $folders[$project->project_id]->resolveWorkspace($project->mode), $records);
    }

    /**
     * @param  list<string>  $ids
     * @param  array<string, ProjectFolder>  $folders
     *
     * @throws ProjectFolderRefused naming the first project whose folder is not ready
     */
    private static function assertFoldersReady(array $ids, array $folders): void
    {
        foreach ($ids as $projectId) {
            if (! isset($folders[$projectId])) {
                throw ProjectFolderRefused::notReady($projectId);
            }
        }
    }
}
