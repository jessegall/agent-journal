<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\ProcessOutput;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Processes\Generated\ProcessOutputResolverMakers;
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
 * The ProcessOutput records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ProcessOutputResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<ProcessOutput>
 *
 * @method static ProcessOutputResolver<ProcessOutput> & RecordResolver<ProcessOutput> oneById(string $id)
 * @method static ProcessOutputResolver<Option<ProcessOutput>> & OptionResolver<ProcessOutput> optionalById(string $id)
 * @method static ProcessOutputResolver<Collection<int, ProcessOutput>> & CollectionResolver<ProcessOutput> manyById(string ...$ids)
 * @method static ProcessOutputResolver<LengthAwarePaginator<int, ProcessOutput>> & PaginatorResolver<ProcessOutput> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<ProcessOutput, ProcessOutputResolver<ProcessOutput> & RecordResolver<ProcessOutput>, ProcessOutputResolver<Option<ProcessOutput>> & OptionResolver<ProcessOutput>, ProcessOutputResolver<Collection<int, ProcessOutput>> & CollectionResolver<ProcessOutput>, ProcessOutputResolver<LengthAwarePaginator<int, ProcessOutput>> & PaginatorResolver<ProcessOutput>> forRun(string $runId)
 * @method static ScopedRecordSelection<ProcessOutput, ProcessOutputResolver<ProcessOutput> & RecordResolver<ProcessOutput>, ProcessOutputResolver<Option<ProcessOutput>> & OptionResolver<ProcessOutput>, ProcessOutputResolver<Collection<int, ProcessOutput>> & CollectionResolver<ProcessOutput>, ProcessOutputResolver<LengthAwarePaginator<int, ProcessOutput>> & PaginatorResolver<ProcessOutput>> byNumber(int $number)
 * @method static ProcessOutputResolver<bool> hasMovedOnFor(string $runId)
 */
class ProcessOutputResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use ProcessOutputResolverMakers<T>
     */
    use ProcessOutputResolverMakers;

    /**
     * The number the run was already given, so a move asked again answers the same one.
     *
     * @return ScopedRecordSelection<ProcessOutput, ProcessOutputResolver<ProcessOutput> & RecordResolver<ProcessOutput>, ProcessOutputResolver<Option<ProcessOutput>> & OptionResolver<ProcessOutput>, ProcessOutputResolver<Collection<int, ProcessOutput>> & CollectionResolver<ProcessOutput>, ProcessOutputResolver<LengthAwarePaginator<int, ProcessOutput>> & PaginatorResolver<ProcessOutput>>
     */
    protected static function scopeForRun(string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRun($runId));
    }

    /**
     * The ProcessOutput records named byNumber.
     *
     * @return ScopedRecordSelection<ProcessOutput, ProcessOutputResolver<ProcessOutput> & RecordResolver<ProcessOutput>, ProcessOutputResolver<Option<ProcessOutput>> & OptionResolver<ProcessOutput>, ProcessOutputResolver<Collection<int, ProcessOutput>> & CollectionResolver<ProcessOutput>, ProcessOutputResolver<LengthAwarePaginator<int, ProcessOutput>> & PaginatorResolver<ProcessOutput>>
     */
    protected static function scopeByNumber(int $number): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->numbered($number));
    }

    /**
     * Whether the run went on in the background under its number.
     *
     * @return ProcessOutputResolver<bool>
     */
    protected static function scopeHasMovedOnFor(string $runId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readHasMovedOnFor($query, $runId));
    }

    /**
     * @param  JournalBuilder<ProcessOutput>  $query
     */
    private static function readHasMovedOnFor(JournalBuilder $query, string $runId): bool
    {
        return $query->ofRun($runId)->movedOn()->exists();
    }
}
