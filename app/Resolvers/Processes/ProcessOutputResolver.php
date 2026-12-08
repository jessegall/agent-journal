<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Models\Support\JournalBuilder;
use App\Processes\Models\ProcessOutput;
use App\Resolvers\Processes\Scopes\ProcessOutputResolverScopes;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProcessOutput records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProcessOutput>
 */
class ProcessOutputResolver extends ModelResolver
{
    use ProcessOutputResolverScopes;

    /**
     * @return class-string<ProcessOutput>
     */
    public static function modelClass(): string
    {
        return ProcessOutput::class;
    }

    /**
     * The ProcessOutput of the id; a missing one is refused by name.
     *
     * @return ProcessOutputResolver<ProcessOutput>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ProcessOutput of the id, or none.
     *
     * @return ProcessOutputResolver<Option<ProcessOutput>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ProcessOutput of the ids, in key order; a missing one is refused by name.
     *
     * @return ProcessOutputResolver<Collection<int, ProcessOutput>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The number the run was already given, so a move asked again answers the same one.
     *
     * @return ScopedRecordSelection<ProcessOutput>
     */
    public static function forRun(string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRun($runId));
    }

    /**
     * The ProcessOutput records named byNumber.
     *
     * @return ScopedRecordSelection<ProcessOutput>
     */
    public static function byNumber(int $number): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->numbered($number));
    }
}
