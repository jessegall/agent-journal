<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Documents\Models\TextUpload;
use Domain\Documents\Resolvers\Concerns\TextUploadResolverIdeSupport;
use Domain\Documents\Resolvers\Scopes\TextUploadResolverScopes;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use Carbon\CarbonImmutable;

/**
 * The TextUpload records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, TextUpload>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static TextUploadResolver<TextUpload> one(string $id)
 * @method static TextUploadResolver<Option<TextUpload>> option(string $id)
 * @method static TextUploadResolver<Collection<int, TextUpload>> collection(string|iterable ...$ids)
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
}
