<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\ProcessOutput;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;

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
