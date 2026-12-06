<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\AgentProject;
use App\Projects\Dtos\ProjectWorkspace;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\ProjectFolder;
use App\Resolvers\Projects\ProjectFolderResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The AgentProject records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, AgentProject>
 *
 * @method AgentProjectResolver one(string $id)
 * @method AgentProjectResolver option(string $id)
 * @method AgentProjectResolver collection(string ...$ids)
 * @method AgentProjectResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forAgent(string $agentId)
 * @method AgentProjectResolver desiredWorkspacesFor(string $agentId)
 */
class AgentProjectResolver extends ModelResolver
{
    /**
     * @return class-string<AgentProject>
     */
    public static function modelClass(): string
    {
        return AgentProject::class;
    }

    /**
     * The agent's projects, its main one first, then by when it was given each.
     *
     * @return ScopedRecordSelection<AgentProject>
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
