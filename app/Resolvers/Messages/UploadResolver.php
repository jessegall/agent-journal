<?php

declare(strict_types=1);

namespace App\Resolvers\Messages;

use App\Messages\Models\Upload;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Messages\Generated\UploadResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Upload records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in UploadResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<Upload>
 *
 * @method static UploadResolver<Upload> & RecordResolver<Upload> oneById(string $id)
 * @method static UploadResolver<Option<Upload>> & OptionResolver<Upload> optionalById(string $id)
 * @method static UploadResolver<Collection<int, Upload>> & CollectionResolver<Upload> manyById(string ...$ids)
 * @method static UploadResolver<LengthAwarePaginator<int, Upload>> & PaginatorResolver<Upload> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<Upload, UploadResolver<Upload> & RecordResolver<Upload>, UploadResolver<Option<Upload>> & OptionResolver<Upload>, UploadResolver<Collection<int, Upload>> & CollectionResolver<Upload>, UploadResolver<LengthAwarePaginator<int, Upload>> & PaginatorResolver<Upload>> unsentAmong(list<string> $ids)
 */
class UploadResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use UploadResolverMakers<T>
     */
    use UploadResolverMakers;

    /**
     * The acting actor's uploads no message carries yet, by id, locked for their message.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<Upload, UploadResolver<Upload> & RecordResolver<Upload>, UploadResolver<Option<Upload>> & OptionResolver<Upload>, UploadResolver<Collection<int, Upload>> & CollectionResolver<Upload>, UploadResolver<LengthAwarePaginator<int, Upload>> & PaginatorResolver<Upload>>
     */
    protected static function scopeUnsentAmong(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($ids)->unsent());
    }
}
