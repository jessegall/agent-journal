<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Models\Support\JournalBuilder;
use App\Projects\Models\Project;
use App\Resolvers\Shell\Concerns\ShellCommandClassificationResolverIdeSupport;
use App\Resolvers\Shell\Scopes\ShellCommandClassificationResolverScopes;
use App\Shell\Models\ShellCommandClassification;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use Carbon\CarbonImmutable;

/**
 * The ShellCommandClassification records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ShellCommandClassification>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static ShellCommandClassificationResolver<ShellCommandClassification> one(string $id)
 * @method static ShellCommandClassificationResolver<Option<ShellCommandClassification>> option(string $id)
 * @method static ShellCommandClassificationResolver<Collection<int, ShellCommandClassification>> collection(string|iterable ...$ids)
 * @method ShellCommandClassificationResolver<T> byId(string $id)
 * @method ShellCommandClassificationResolver<T> byIds(list<string> $ids)
 * @method ShellCommandClassificationResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ShellCommandClassificationResolver<T> ignoringMissing()
 * @method ShellCommandClassificationResolver<T> ofProgram(string $program)
 * @method ShellCommandClassificationResolver<T> acrossProjects()
 * @method ShellCommandClassificationResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ShellCommandClassificationResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ShellCommandClassificationResolver<T> oldestFirst()
 * @method ShellCommandClassificationResolver<T> newestFirst()
 * @method ShellCommandClassificationResolver<T> updatedSince(CarbonImmutable $moment)
 * @method ShellCommandClassificationResolver<T> ofProject(string $projectId)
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
