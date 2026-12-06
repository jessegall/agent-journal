<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Projects\Models\Project;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Shell\Generated\ShellCommandClassificationResolverMakers;
use App\Shell\Models\ShellCommandClassification;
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
 * The ShellCommandClassification records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ShellCommandClassificationResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<ShellCommandClassification>
 *
 * @method static ShellCommandClassificationResolver<ShellCommandClassification> & RecordResolver<ShellCommandClassification> oneById(string $id)
 * @method static ShellCommandClassificationResolver<Option<ShellCommandClassification>> & OptionResolver<ShellCommandClassification> optionalById(string $id)
 * @method static ShellCommandClassificationResolver<Collection<int, ShellCommandClassification>> & CollectionResolver<ShellCommandClassification> manyById(string ...$ids)
 * @method static ShellCommandClassificationResolver<LengthAwarePaginator<int, ShellCommandClassification>> & PaginatorResolver<ShellCommandClassification> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<ShellCommandClassification, ShellCommandClassificationResolver<ShellCommandClassification> & RecordResolver<ShellCommandClassification>, ShellCommandClassificationResolver<Option<ShellCommandClassification>> & OptionResolver<ShellCommandClassification>, ShellCommandClassificationResolver<Collection<int, ShellCommandClassification>> & CollectionResolver<ShellCommandClassification>, ShellCommandClassificationResolver<LengthAwarePaginator<int, ShellCommandClassification>> & PaginatorResolver<ShellCommandClassification>> forProgram(string $program)
 * @method static ShellCommandClassificationResolver<list<string>> classifiedAmong(list<string> $programs)
 */
class ShellCommandClassificationResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use ShellCommandClassificationResolverMakers<T>
     */
    use ShellCommandClassificationResolverMakers;

    /**
     * The current project's classification of the program, or none.
     *
     * @return ScopedRecordSelection<ShellCommandClassification, ShellCommandClassificationResolver<ShellCommandClassification> & RecordResolver<ShellCommandClassification>, ShellCommandClassificationResolver<Option<ShellCommandClassification>> & OptionResolver<ShellCommandClassification>, ShellCommandClassificationResolver<Collection<int, ShellCommandClassification>> & CollectionResolver<ShellCommandClassification>, ShellCommandClassificationResolver<LengthAwarePaginator<int, ShellCommandClassification>> & PaginatorResolver<ShellCommandClassification>>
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
