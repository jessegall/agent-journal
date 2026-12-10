<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\Delegates\PaginatorResolver;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Domain\Documents\Models\TextUpload;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The TextUpload records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, TextUpload>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method TextUploadResolver<T> byId(string $id)
 * @method TextUploadResolver<T> byIds(list<string> $ids)
 * @method TextUploadResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method TextUploadResolver<T> ignoringMissing()
 * @method TextUploadResolver<T> inProgress()
 * @method TextUploadResolver<T> unexpired()
 * @method TextUploadResolver<T> acrossProjects()
 * @method TextUploadResolver<T> createdBefore(CarbonImmutable $moment)
 * @method TextUploadResolver<T> createdAfter(CarbonImmutable $moment)
 * @method TextUploadResolver<T> oldestFirst()
 * @method TextUploadResolver<T> newestFirst()
 * @method TextUploadResolver<T> updatedSince(CarbonImmutable $moment)
 * @method TextUploadResolver<T> ofProject(string $projectId)
 *
 * @deprecated
 */
class TextUploadResolver extends ModelResolver
{
    /**
     * @return class-string<TextUpload>
     */
    public static function modelClass(): string
    {
        return TextUpload::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return TextUploadResolver<TextUpload>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return TextUploadResolver<Option<TextUpload>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return TextUploadResolver<Collection<int, TextUpload>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return TextUploadResolver<LengthAwarePaginator<int, TextUpload>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
