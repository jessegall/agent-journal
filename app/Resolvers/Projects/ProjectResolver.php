<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Projects\Models\Project;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use PhpOption\Option;

/**
 * The Project records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Project>
 */
class ProjectResolver extends ModelResolver
{
    /**
     * @return class-string<Project>
     */
    public static function modelClass(): string
    {
        return Project::class;
    }

    /**
     * Every connected project, by label, without those whose folder the owner removed; an installation connects a handful.
     *
     * @return ScopedRecordSelection<Project>
     */
    public static function listed(): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withoutRemovedFolder()->inLabelOrder());
    }

    /**
     * A page of the installation owner's projects in id order, after this id: the catalogue every agent may list, whatever its own project.
     *
     * @return ScopedRecordSelection<Project>
     */
    public static function cataloguePage(string|null $afterId, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->inIdOrder()->afterId($afterId)->limit($limit));
    }

    /**
     * The projects linked from a folder on another machine, newest first, with their folders.
     *
     * @return ScopedRecordSelection<Project>
     */
    public static function linkedFromHostMachines(): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withLinkedFolder()->with('linkedFolder')->limit(100));
    }

    /**
     * The project whose linked folder's key has the digest, with that folder.
     *
     * @return ScopedRecordSelection<Project>
     */
    public static function holdingLinkedFolderKey(string $digest): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->holdingLinkedFolderKey($digest)->with('linkedFolder'));
    }

    /**
     * The project under the key; none before it is made.
     *
     * @return ScopedRecordSelection<Project>
     */
    public static function withKey(string $key): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withKey($key));
    }

    /**
     * The journal's own project, none before it is made.
     *
     * @return ProjectResolver<Option<Project>>
     */
    public static function localWhenMade(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readLocalWhenMade($query));
    }

    /**
     * @param  JournalBuilder<Project>  $query
     * @return Option<Project>
     */
    private static function readLocalWhenMade(JournalBuilder $query): Option
    {
        return Option::fromValue($query->withKey(Project::localKey())->first());
    }

    /**
     * The label of each of these projects, by project id.
     *
     * @param  list<string>  $ids
     * @return ProjectResolver<array<string, string>>
     */
    public static function labelsFor(array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readLabelsFor($query, $ids));
    }

    /**
     * @param  JournalBuilder<Project>  $query
     * @param  list<string>  $ids
     * @return array<string, string>
     */
    private static function readLabelsFor(JournalBuilder $query, array $ids): array
    {
        return $query->whereKey($ids)->limit(max(count($ids), 1))->pluck('label', 'id')->all();
    }
}
