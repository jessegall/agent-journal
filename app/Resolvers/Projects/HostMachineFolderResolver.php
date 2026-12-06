<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Projects\Models\HostMachineFolder;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The HostMachineFolder records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, HostMachineFolder>
 *
 * @method HostMachineFolderResolver one(string $id)
 * @method HostMachineFolderResolver option(string $id)
 * @method HostMachineFolderResolver collection(string ...$ids)
 * @method HostMachineFolderResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection linked()
 * @method ScopedRecordSelection linkedWithId(string $id)
 * @method ScopedRecordSelection linkedForProject(string $projectId)
 * @method ScopedRecordSelection linkedByKeyDigest(string $digest)
 */
class HostMachineFolderResolver extends ModelResolver
{
    /**
     * @return class-string<HostMachineFolder>
     */
    public static function modelClass(): string
    {
        return HostMachineFolder::class;
    }

    /**
     * The folders linked from other machines that are not removed, newest first.
     *
     * @return ScopedRecordSelection<HostMachineFolder>
     */
    protected static function scopeLinked(): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->linked()->newestFirst()->limit(100));
    }

    /**
     * The linked folder with the id; none for a removed one.
     *
     * @return ScopedRecordSelection<HostMachineFolder>
     */
    protected static function scopeLinkedWithId(string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->acrossActors()->linked()->whereKey($id));
    }

    /**
     * The project's linked folder on another machine, locked for its removal; none for a project with no such folder.
     *
     * @return ScopedRecordSelection<HostMachineFolder>
     */
    protected static function scopeLinkedForProject(string $projectId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->acrossActors()->linked()->ofProject($projectId));
    }

    /**
     * The linked folder whose folder key has the digest; none for an unknown key or a removed folder.
     *
     * @return ScopedRecordSelection<HostMachineFolder>
     */
    protected static function scopeLinkedByKeyDigest(string $digest): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->acrossActors()->linked()->withKeyDigest($digest));
    }
}
