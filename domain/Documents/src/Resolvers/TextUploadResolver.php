<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Sessions\Contracts\SessionProvenance;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Documents\Exceptions\UploadExpired;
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
 * @method TextUploadResolver one(string $id)
 * @method TextUploadResolver option(string $id)
 * @method TextUploadResolver collection(string ...$ids)
 * @method TextUploadResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection unexpiredWithId(string $id)
 * @method ScopedRecordSelection sealedWithId(string $id)
 * @method TextUploadResolver sealedFor(SessionProvenance $sessions, string $sessionId, string $id)
 * @method TextUploadResolver countActive()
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
