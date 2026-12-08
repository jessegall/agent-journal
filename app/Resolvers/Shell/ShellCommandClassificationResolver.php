<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Models\Support\JournalBuilder;
use App\Projects\Models\Project;
use App\Resolvers\Shell\Scopes\ShellCommandClassificationResolverScopes;
use App\Shell\Models\ShellCommandClassification;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ShellCommandClassification records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ShellCommandClassification>
 */
class ShellCommandClassificationResolver extends ModelResolver
{
    use ShellCommandClassificationResolverScopes;

    /**
     * @return class-string<ShellCommandClassification>
     */
    public static function modelClass(): string
    {
        return ShellCommandClassification::class;
    }

    /**
     * The ShellCommandClassification of the id; a missing one is refused by name.
     *
     * @return ShellCommandClassificationResolver<ShellCommandClassification>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ShellCommandClassification of the id, or none.
     *
     * @return ShellCommandClassificationResolver<Option<ShellCommandClassification>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ShellCommandClassification of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return ShellCommandClassificationResolver<Collection<int, ShellCommandClassification>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * Those of the programs the current project has classified.
     *
     * @param  list<string>  $programs
     * @return ShellCommandClassificationResolver<list<string>>
     */
    public static function classifiedAmong(array $programs): self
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
        if (! self::hasPrograms($programs)) {
            return [];
        }

        $classified = $query->ofPrograms($programs)->limit(count($programs))->pluck('program');

        return array_values($classified->all());
    }

    /**
     * @param  array<array-key, mixed>  $programs
     *
     * @phpstan-assert-if-true !array{} $programs
     */
    private static function hasPrograms(array $programs): bool
    {
        return $programs !== [];
    }
}
