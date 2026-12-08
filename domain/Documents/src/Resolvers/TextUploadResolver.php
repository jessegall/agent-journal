<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Documents\Exceptions\UploadExpired;
use Domain\Documents\Models\TextUpload;
use Domain\Documents\Resolvers\Concerns\TextUploadResolverIdeSupport;
use Domain\Documents\Resolvers\Scopes\TextUploadResolverScopes;

/**
 * The TextUpload records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, TextUpload>
 */
class TextUploadResolver extends ModelResolver
{
    use TextUploadResolverIdeSupport;
    use TextUploadResolverScopes;

    /**
     * How many uploads are open: not expired and not yet used.
     *
     * @return TextUploadResolver<int>
     */
    public static function countActive(): self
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

    /**
     * The TextUpload records named sealed.
     *
     * @return ScopedRecordSelection<TextUpload>
     */
    public static function sealedWithId(string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->unexpired()->alreadySealed()->whereKey($id))
            ->refusing(UploadExpired::forUpload());
    }

    /**
     * The TextUpload records named all.
     *
     * @return ScopedRecordSelection<TextUpload>
     */
    public static function unexpiredWithId(string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->unexpired()
            ->whereKey($id))
            ->refusing(UploadExpired::forUpload());
    }
}
