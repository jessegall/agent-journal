<?php

declare(strict_types=1);

namespace App\Resolvers\Messages;

use App\Messages\Models\Upload;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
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
 * @method UploadResolver<Upload> one(string $id)
 * @method UploadResolver<Option<Upload>> option(string $id)
 * @method UploadResolver collection(string ...$ids)
 * @method UploadResolver paginator(RecordPage $page, string ...$ids)
 *
 * @phpstan-method UploadResolver<Collection<int, Upload>> collection(string ...$ids)
 * @phpstan-method UploadResolver<LengthAwarePaginator<int, Upload>> paginator(RecordPage $page, string ...$ids)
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
