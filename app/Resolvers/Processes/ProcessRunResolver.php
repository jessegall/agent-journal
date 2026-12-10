<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Models\Support\JournalBuilder;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\Concerns\ProcessRunResolverIdeSupport;
use App\Resolvers\Processes\Scopes\ProcessRunResolverScopes;
use App\Support\Resolver\ModelResolver;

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
}
