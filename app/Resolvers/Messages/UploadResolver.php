<?php

declare(strict_types=1);

namespace App\Resolvers\Messages;

use App\Messages\Models\Upload;
use App\Resolvers\Messages\Concerns\UploadResolverIdeSupport;
use App\Resolvers\Messages\Scopes\UploadResolverScopes;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Actors\ActorReference;
use Carbon\CarbonImmutable;

/**
 * The Upload records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Upload>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static UploadResolver<Upload> one(string $id)
 * @method static UploadResolver<Option<Upload>> option(string $id)
 * @method static UploadResolver<Collection<int, Upload>> collection(string|iterable ...$ids)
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
}
