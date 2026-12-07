<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\EngineDiagnostics;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;

/**
 * The EngineDiagnostics records a caller may read: every method reads within them. Its own makers go here; the
 * standard ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, EngineDiagnostics>
 *
 * @method EngineDiagnosticsResolver one(string $id)
 * @method EngineDiagnosticsResolver option(string $id)
 * @method EngineDiagnosticsResolver collection(string ...$ids)
 * @method EngineDiagnosticsResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection ofStacks(list $stackIds)
 */
class EngineDiagnosticsResolver extends ModelResolver
{
    /**
     * @return class-string<EngineDiagnostics>
     */
    public static function modelClass(): string
    {
        return EngineDiagnostics::class;
    }

    /**
     * The diagnostics of these stacks, with their frame times.
     *
     * @param  list<string>  $stackIds
     * @return ScopedRecordSelection<EngineDiagnostics>
     */
    protected static function scopeOfStacks(array $stackIds): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofStacks($stackIds)->with('frameTimes'));
    }
}
