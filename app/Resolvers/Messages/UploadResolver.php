<?php

declare(strict_types=1);

namespace App\Resolvers\Messages;

use App\Messages\Models\Upload;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @method UploadResolver one(string $id)
 * @method UploadResolver option(string $id)
 * @method UploadResolver collection(string ...$ids)
 * @method UploadResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection unsentAmong(list $ids)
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
     * The acting actor's uploads no message carries yet, by id, locked for their message.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<Upload>
     */
    protected static function scopeUnsentAmong(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($ids)->unsent());
    }
}
