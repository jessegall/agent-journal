<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Actors\ActorReference;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\Delegates\PaginatorResolver;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Domain\Documents\Models\Document;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Document records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Document>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method DocumentResolver<T> byId(string $id)
 * @method DocumentResolver<T> byIds(list<string> $ids)
 * @method DocumentResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method DocumentResolver<T> ignoringMissing()
 * @method DocumentResolver<T> sharedPublished()
 * @method DocumentResolver<T> withNumber(int $number)
 * @method DocumentResolver<T> withDraftHeldBy(ActorReference $author)
 * @method DocumentResolver<T> changedBetween(CarbonImmutable $from, CarbonImmutable $until)
 * @method DocumentResolver<T> numberedInJournal(int $number)
 * @method DocumentResolver<T> withReference(string|int $reference)
 * @method DocumentResolver<T> oldestFirst()
 * @method DocumentResolver<T> newestFirst()
 * @method DocumentResolver<T> acrossProjects()
 * @method DocumentResolver<T> createdBefore(CarbonImmutable $moment)
 * @method DocumentResolver<T> createdAfter(CarbonImmutable $moment)
 * @method DocumentResolver<T> updatedSince(CarbonImmutable $moment)
 * @method DocumentResolver<T> ofNumberGroup(string $numberGroupId)
 * @method DocumentResolver<T> ofProject(string $projectId)
 *
 * @deprecated
 */
class DocumentResolver extends ModelResolver
{
    /**
     * @return class-string<Document>
     */
    public static function modelClass(): string
    {
        return Document::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return DocumentResolver<Document>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return DocumentResolver<Option<Document>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return DocumentResolver<Collection<int, Document>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return DocumentResolver<LengthAwarePaginator<int, Document>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
