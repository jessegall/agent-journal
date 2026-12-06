<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Sessions\Contracts\SessionProvenance;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Domain\Documents\Exceptions\UploadExpired;
use Domain\Documents\Models\TextUpload;
use Domain\Documents\Resolvers\Generated\TextUploadResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The TextUpload records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in TextUploadResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<TextUpload>
 *
 * @method static ScopedRecords<TextUpload, TextUploadResolver<TextUpload> & RecordResolver<TextUpload>, TextUploadResolver<Option<TextUpload>> & OptionResolver<TextUpload>, TextUploadResolver<Collection<int, TextUpload>> & CollectionResolver<TextUpload>, TextUploadResolver<LengthAwarePaginator<int, TextUpload>> & PaginatorResolver<TextUpload>> all(string $id)
 * @method static ScopedRecords<TextUpload, TextUploadResolver<TextUpload> & RecordResolver<TextUpload>, TextUploadResolver<Option<TextUpload>> & OptionResolver<TextUpload>, TextUploadResolver<Collection<int, TextUpload>> & CollectionResolver<TextUpload>, TextUploadResolver<LengthAwarePaginator<int, TextUpload>> & PaginatorResolver<TextUpload>> sealed(string $id)
 */
class TextUploadResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use TextUploadResolverMakers<T>
     */
    use TextUploadResolverMakers;

    /**
     * The TextUpload records named all.
     *
     * @return ScopedRecords<TextUpload, TextUploadResolver<TextUpload> & RecordResolver<TextUpload>, TextUploadResolver<Option<TextUpload>> & OptionResolver<TextUpload>, TextUploadResolver<Collection<int, TextUpload>> & CollectionResolver<TextUpload>, TextUploadResolver<LengthAwarePaginator<int, TextUpload>> & PaginatorResolver<TextUpload>>
     */
    protected static function scopeAll(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->unexpired()
            ->whereKey($id))
            ->refusing(UploadExpired::forUpload());
    }

    /**
     * The TextUpload records named sealed.
     *
     * @return ScopedRecords<TextUpload, TextUploadResolver<TextUpload> & RecordResolver<TextUpload>, TextUploadResolver<Option<TextUpload>> & OptionResolver<TextUpload>, TextUploadResolver<Collection<int, TextUpload>> & CollectionResolver<TextUpload>, TextUploadResolver<LengthAwarePaginator<int, TextUpload>> & PaginatorResolver<TextUpload>>
     */
    protected static function scopeSealed(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->unexpired()->alreadySealed()->whereKey($id))
            ->refusing(UploadExpired::forUpload());
    }

    /**
     * The sealed upload as the given session reads it: its own uploads only.
     *
     * @return TextUploadResolver<TextUpload>
     *
     * @throws UploadExpired
     */
    public static function sealedFor(SessionProvenance $sessions, string $sessionId, string $id): self
    {
        return new self(static fn (JournalBuilder $query) => self::readSealedFor($query, $sessions, $sessionId, $id));
    }

    /**
     * @param  JournalBuilder<TextUpload>  $query
     *
     * @throws UploadExpired
     */
    private static function readSealedFor(
        JournalBuilder $query,
        SessionProvenance $sessions,
        string $sessionId,
        string $id,
    ): TextUpload {
        $uploads = $query->withoutGlobalScope(TextUpload::SESSION_SCOPE);

        return $sessions
            ->fromSession($uploads, $sessionId)
            ->unexpired()
            ->alreadySealed()
            ->findOr($id, UploadExpired::throwing()->forUpload());
    }

    /**
     * How many uploads are open: not expired and not yet used.
     *
     * @return TextUploadResolver<int>
     */
    public static function countActive(): self
    {
        return new self(static fn (JournalBuilder $query) => self::readCountActive($query));
    }

    /**
     * @param  JournalBuilder<TextUpload>  $query
     */
    private static function readCountActive(JournalBuilder $query): int
    {
        return $query->unexpired()->unconsumed()->count();
    }
}
