<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Models\Support\JournalBuilder;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\Concerns\ProcessRunResolverIdeSupport;
use App\Resolvers\Processes\Scopes\ProcessRunResolverScopes;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;

/**
 * The ProcessRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProcessRun>
 */
class ProcessRunResolver extends ModelResolver
{
    use ProcessRunResolverIdeSupport;
    use ProcessRunResolverScopes;

    /**
     * The runs whoever started them and whichever project is selected, for the journal's own work on a run.
     */
    public function acrossOwners(): static
    {
        return $this->within(self::scopeAcrossActors())->within(self::scopeAcrossProjects());
    }

    /**
     * The runs with every segment of their output loaded.
     */
    public function withAllSegments(): static
    {
        return $this->within(self::scopeWithAllSegments());
    }

    /**
     * Whether the actor-and-project policy lets the reader read the whole run.
     *
     * @return ProcessRunResolver<bool>
     */
    public static function isFullyReadable(string $runId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsFullyReadable($query, $runId));
    }

    /**
     * @param  JournalBuilder<ProcessRun>  $query
     */
    private static function readIsFullyReadable(JournalBuilder $query, string $runId): bool
    {
        return $query->forActor()->whereKey($runId)->exists();
    }

    /**
     * The run with this id whichever actor started it, within the chosen project.
     *
     * @return ScopedRecordSelection<ProcessRun>
     */
    public static function forAnyoneInProjectWithId(string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->acrossActors()->whereKey($runId));
    }
}
