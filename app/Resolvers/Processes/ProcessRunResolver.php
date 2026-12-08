<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Models\Support\JournalBuilder;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\Scopes\ProcessRunResolverScopes;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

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
    use ProcessRunResolverScopes;

    /**
     * @return class-string<ProcessRun>
     */
    public static function modelClass(): string
    {
        return ProcessRun::class;
    }

    /**
     * The ProcessRun of the id; a missing one is refused by name.
     *
     * @return ProcessRunResolver<ProcessRun>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ProcessRun of the id, or none.
     *
     * @return ProcessRunResolver<Option<ProcessRun>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ProcessRun of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return ProcessRunResolver<Collection<int, ProcessRun>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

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
     * Which of these runs belong to the caller.
     *
     * @param  list<string>  $ids
     * @return ProcessRunResolver<list<string>>
     */
    public static function callerIdsAmong(array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readCallerIdsAmong($query, $ids));
    }

    /**
     * @param  JournalBuilder<ProcessRun>  $query
     * @param  list<string>  $ids
     * @return list<string>
     */
    private static function readCallerIdsAmong(JournalBuilder $query, array $ids): array
    {
        $runIds = $query->whereKey($ids)->limit(count($ids))->pluck('id')->all();

        return self::idsOf($runIds);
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
}
