<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Messages;

use App\Deprecated\Actors\ActorReference;
use App\Messages\Models\Upload;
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
 * The Upload records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Upload>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method UploadResolver<T> byId(string $id)
 * @method UploadResolver<T> byIds(list<string> $ids)
 * @method UploadResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method UploadResolver<T> ignoringMissing()
 * @method UploadResolver<T> unsentAmong(string|list<string> ...$ids)
 * @method UploadResolver<T> acrossActors()
 * @method UploadResolver<T> ownedBy(ActorReference $actor)
 * @method UploadResolver<T> byActor(ActorReference $actor)
 * @method UploadResolver<T> acrossOwners()
 * @method UploadResolver<T> createdBefore(CarbonImmutable $moment)
 * @method UploadResolver<T> createdAfter(CarbonImmutable $moment)
 * @method UploadResolver<T> oldestFirst()
 * @method UploadResolver<T> newestFirst()
 * @method UploadResolver<T> updatedSince(CarbonImmutable $moment)
 *
 * @deprecated
 */
class UploadResolver extends ModelResolver
{
    /**
     * @return class-string<Upload>
     */
    public static function modelClass(): string
    {
        return Upload::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return UploadResolver<Upload>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return UploadResolver<Option<Upload>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return UploadResolver<Collection<int, Upload>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return UploadResolver<LengthAwarePaginator<int, Upload>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
