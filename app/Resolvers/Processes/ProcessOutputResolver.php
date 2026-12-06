<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\ProcessOutput;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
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
 *
 * @method ProcessOutputResolver one(string $id)
 * @method ProcessOutputResolver option(string $id)
 * @method ProcessOutputResolver collection(string ...$ids)
 * @method ProcessOutputResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forRun(string $runId)
 * @method ScopedRecordSelection byNumber(int $number)
 * @method ProcessOutputResolver hasMovedOnFor(string $runId)
 */
class ProcessOutputResolver extends ModelResolver
{
    /**
     * @return class-string<ProcessOutput>
     */
    public static function modelClass(): string
    {
        return ProcessOutput::class;
    }

    /**
     * The number the run was already given, so a move asked again answers the same one.
     *
     * @return ScopedRecordSelection<ProcessOutput>
     */
    protected static function scopeForRun(string $runId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRun($runId));
    }

    /**
     * The ProcessOutput records named byNumber.
     *
     * @return ScopedRecordSelection<ProcessOutput>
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
