<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Resolvers\Contracts\SubjectResolver;
use App\Sessions\Contracts\SessionProvenance;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @implements SubjectResolver<TextUpload>
 *
 * @method static TextUploadResolver<TextUpload> & RecordResolver<TextUpload> oneById(string $id)
 * @method static TextUploadResolver<Option<TextUpload>> & OptionResolver<TextUpload> optionalById(string $id)
 * @method static TextUploadResolver<Collection<int, TextUpload>> & CollectionResolver<TextUpload> manyById(string ...$ids)
 * @method static TextUploadResolver<LengthAwarePaginator<int, TextUpload>> & PaginatorResolver<TextUpload> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<TextUpload, TextUploadResolver<TextUpload> & RecordResolver<TextUpload>, TextUploadResolver<Option<TextUpload>> & OptionResolver<TextUpload>, TextUploadResolver<Collection<int, TextUpload>> & CollectionResolver<TextUpload>, TextUploadResolver<LengthAwarePaginator<int, TextUpload>> & PaginatorResolver<TextUpload>> unexpiredWithId(string $id)
 * @method static ScopedRecordSelection<TextUpload, TextUploadResolver<TextUpload> & RecordResolver<TextUpload>, TextUploadResolver<Option<TextUpload>> & OptionResolver<TextUpload>, TextUploadResolver<Collection<int, TextUpload>> & CollectionResolver<TextUpload>, TextUploadResolver<LengthAwarePaginator<int, TextUpload>> & PaginatorResolver<TextUpload>> sealedWithId(string $id)
 * @method static TextUploadResolver<TextUpload> sealedFor(SessionProvenance $sessions, string $sessionId, string $id)
 * @method static TextUploadResolver<int> countActive()
 */
class TextUploadResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use TextUploadResolverMakers<T>
     */
    use TextUploadResolverMakers;

    /**
     * The TextUpload records named all.
     *
     * @return ScopedRecordSelection<TextUpload, TextUploadResolver<TextUpload> & RecordResolver<TextUpload>, TextUploadResolver<Option<TextUpload>> & OptionResolver<TextUpload>, TextUploadResolver<Collection<int, TextUpload>> & CollectionResolver<TextUpload>, TextUploadResolver<LengthAwarePaginator<int, TextUpload>> & PaginatorResolver<TextUpload>>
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
     * @return ScopedRecordSelection<TextUpload, TextUploadResolver<TextUpload> & RecordResolver<TextUpload>, TextUploadResolver<Option<TextUpload>> & OptionResolver<TextUpload>, TextUploadResolver<Collection<int, TextUpload>> & CollectionResolver<TextUpload>, TextUploadResolver<LengthAwarePaginator<int, TextUpload>> & PaginatorResolver<TextUpload>>
     */
    protected static function scopeSealedWithId(string $id): ScopedRecordSelection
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
    protected static function scopeSealedFor(SessionProvenance $sessions, string $sessionId, string $id): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readSealedFor($query, $sessions, $sessionId, $id));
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
