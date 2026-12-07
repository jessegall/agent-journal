<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Documents\Exceptions\UploadExpired;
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
 * @method TextUploadResolver<TextUpload> one(string $id)
 * @method TextUploadResolver<Option<TextUpload>> option(string $id)
 * @method TextUploadResolver collection(string ...$ids)
 * @method TextUploadResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection unexpiredWithId(string $id)
 * @method ScopedRecordSelection sealedWithId(string $id)
 * @method TextUploadResolver<int> countActive()
 *
 * @phpstan-method TextUploadResolver<Collection<int, TextUpload>> collection(string ...$ids)
 * @phpstan-method TextUploadResolver<LengthAwarePaginator<int, TextUpload>> paginator(RecordPage $page, string ...$ids)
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
     * The TextUpload records named all.
     *
     * @return ScopedRecordSelection<TextUpload>
     */
    protected static function scopeUnexpiredWithId(string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->unexpired()
            ->whereKey($id))
            ->refusing(UploadExpired::forUpload());
    }

    /**
     * The TextUpload records named sealed.
     *
     * @return ScopedRecordSelection<TextUpload>
     */
    protected static function scopeSealedWithId(string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->unexpired()->alreadySealed()->whereKey($id))
            ->refusing(UploadExpired::forUpload());
    }

    /**
     * How many uploads are open: not expired and not yet used.
     *
     * @return TextUploadResolver<int>
     */
    protected static function scopeCountActive(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readCountActive($query));
    }

    /**
     * @param  JournalBuilder<TextUpload>  $query
     */
    private static function readCountActive(JournalBuilder $query): int
    {
        return $query->unexpired()->unconsumed()->count();
    }
}
