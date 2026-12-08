<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Documents\Exceptions\UploadExpired;
use Domain\Documents\Models\TextUpload;
use Domain\Documents\Resolvers\Scopes\TextUploadResolverScopes;
use Illuminate\Support\Collection;
use PhpOption\Option;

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
    use TextUploadResolverScopes;

    /**
     * @return class-string<TextUpload>
     */
    public static function modelClass(): string
    {
        return TextUpload::class;
    }

    /**
     * The TextUpload of the id; a missing one is refused by name.
     *
     * @return TextUploadResolver<TextUpload>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The TextUpload of the id, or none.
     *
     * @return TextUploadResolver<Option<TextUpload>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every TextUpload of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return TextUploadResolver<Collection<int, TextUpload>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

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
