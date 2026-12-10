<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Domain\Documents\Models\TextUpload;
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
 * @method static TextUploadResolver<TextUpload> one(string $id)
 * @method static TextUploadResolver<Option<TextUpload>> option(string $id)
 * @method static TextUploadResolver<Collection<int, TextUpload>> collection(string|iterable<mixed> ...$ids)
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
