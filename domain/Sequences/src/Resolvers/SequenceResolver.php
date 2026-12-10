<?php

declare(strict_types=1);

namespace Domain\Sequences\Resolvers;

use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Domain\Sequences\Exceptions\SequenceMissing;
use Domain\Sequences\Models\Sequence;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Sequence records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Sequence>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method SequenceResolver<T> byId(string $id)
 * @method SequenceResolver<T> byIds(list<string> $ids)
 * @method SequenceResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method SequenceResolver<T> ignoringMissing()
 * @method SequenceResolver<T> acrossProjects()
 * @method SequenceResolver<T> createdBefore(CarbonImmutable $moment)
 * @method SequenceResolver<T> createdAfter(CarbonImmutable $moment)
 * @method SequenceResolver<T> oldestFirst()
 * @method SequenceResolver<T> newestFirst()
 * @method SequenceResolver<T> updatedSince(CarbonImmutable $moment)
 * @method SequenceResolver<T> forSequenceRun(string $sequenceRunId)
 * @method SequenceResolver<T> ofProject(string $projectId)
 *
 * @deprecated
 */
class SequenceResolver extends ModelResolver
{
    /**
     * @return class-string<Sequence>
     */
    public static function modelClass(): string
    {
        return Sequence::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return SequenceResolver<Sequence>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return SequenceResolver<Option<Sequence>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return SequenceResolver<Collection<int, Sequence>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return SequenceResolver<LengthAwarePaginator<int, Sequence>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }

    /**
     * The refusal of an id no Sequence has.
     */
    protected static function missing(string $id): Exception
    {
        return SequenceMissing::forId($id);
    }
}
