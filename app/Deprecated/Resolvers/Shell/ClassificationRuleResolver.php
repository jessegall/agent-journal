<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Shell;

use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Shell\Models\ClassificationRule;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use App\Deprecated\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ClassificationRule records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ClassificationRule>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method ClassificationRuleResolver<T> byId(string $id)
 * @method ClassificationRuleResolver<T> byIds(list<string> $ids)
 * @method ClassificationRuleResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ClassificationRuleResolver<T> ignoringMissing()
 * @method ClassificationRuleResolver<T> acrossProjects()
 * @method ClassificationRuleResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ClassificationRuleResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ClassificationRuleResolver<T> oldestFirst()
 * @method ClassificationRuleResolver<T> newestFirst()
 * @method ClassificationRuleResolver<T> updatedSince(CarbonImmutable $moment)
 * @method ClassificationRuleResolver<T> ofProject(string $projectId)
 *
 * @deprecated
 */
class ClassificationRuleResolver extends ModelResolver
{
    /**
     * @return class-string<ClassificationRule>
     */
    public static function modelClass(): string
    {
        return ClassificationRule::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return ClassificationRuleResolver<ClassificationRule>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return ClassificationRuleResolver<Option<ClassificationRule>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ClassificationRuleResolver<Collection<int, ClassificationRule>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ClassificationRuleResolver<LengthAwarePaginator<int, ClassificationRule>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }

    /**
     * The active rules with their active revisions, at most this many.
     *
     * @return ScopedRecordSelection<ClassificationRule>
     */
    public static function activeWithRevision(int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->active()
            ->with('activeRevision')
            ->limit($limit));
    }
}
