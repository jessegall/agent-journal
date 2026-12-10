<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Shell;

use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Shell\Models\ShellCommandClassification;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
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
 * Written by php tools/refactor resolver-methods:
 *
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
 *
 * @deprecated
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
     * The record of the id; a missing one is refused by name.
     *
     * @return ShellCommandClassificationResolver<ShellCommandClassification>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return ShellCommandClassificationResolver<Option<ShellCommandClassification>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ShellCommandClassificationResolver<Collection<int, ShellCommandClassification>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ShellCommandClassificationResolver<LengthAwarePaginator<int, ShellCommandClassification>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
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
