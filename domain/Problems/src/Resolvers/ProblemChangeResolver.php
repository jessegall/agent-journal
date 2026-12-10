<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\Delegates\PaginatorResolver;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Domain\Problems\Models\ProblemChange;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProblemChange records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProblemChange>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method ProblemChangeResolver<T> byId(string $id)
 * @method ProblemChangeResolver<T> byIds(list<string> $ids)
 * @method ProblemChangeResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ProblemChangeResolver<T> ignoringMissing()
 * @method ProblemChangeResolver<T> newestSequenceFirst()
 * @method ProblemChangeResolver<T> oldestSequenceFirst()
 * @method ProblemChangeResolver<T> afterSequence(int $sequence)
 * @method ProblemChangeResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ProblemChangeResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ProblemChangeResolver<T> oldestFirst()
 * @method ProblemChangeResolver<T> newestFirst()
 * @method ProblemChangeResolver<T> updatedSince(CarbonImmutable $moment)
 *
 * @deprecated
 */
class ProblemChangeResolver extends ModelResolver
{
    /**
     * @return class-string<ProblemChange>
     */
    public static function modelClass(): string
    {
        return ProblemChange::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return ProblemChangeResolver<ProblemChange>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return ProblemChangeResolver<Option<ProblemChange>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ProblemChangeResolver<Collection<int, ProblemChange>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ProblemChangeResolver<LengthAwarePaginator<int, ProblemChange>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
