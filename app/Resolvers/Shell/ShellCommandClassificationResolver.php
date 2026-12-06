<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Projects\Models\Project;
use App\Shell\Models\ShellCommandClassification;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ShellCommandClassification records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ShellCommandClassification>
 *
 * @method ShellCommandClassificationResolver one(string $id)
 * @method ShellCommandClassificationResolver option(string $id)
 * @method ShellCommandClassificationResolver collection(string ...$ids)
 * @method ShellCommandClassificationResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forProgram(string $program)
 * @method ShellCommandClassificationResolver classifiedAmong(list $programs)
 */
class ShellCommandClassificationResolver extends ModelResolver
{
    /**
     * @return class-string<ShellCommandClassification>
     */
    public static function modelClass(): string
    {
        return ShellCommandClassification::class;
    }

    /**
     * The current project's classification of the program, or none.
     *
     * @return ScopedRecordSelection<ShellCommandClassification>
     */
    protected static function scopeForProgram(string $program): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofProgram($program));
    }

    /**
     * Those of the programs the current project has classified.
     *
     * @param  list<string>  $programs
     * @return ShellCommandClassificationResolver<list<string>>
     */
    protected static function scopeClassifiedAmong(array $programs): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readClassifiedAmong($query, $programs));
    }

    /**
     * @param  JournalBuilder<ShellCommandClassification>  $query
     * @param  list<string>  $programs
     * @return list<string>
     */
    private static function readClassifiedAmong(JournalBuilder $query, array $programs): array
    {
        if ($programs === []) {
            return [];
        }

        $classified = $query->ofPrograms($programs)->limit(count($programs))->pluck('program');

        return array_values($classified->all());
    }
}
