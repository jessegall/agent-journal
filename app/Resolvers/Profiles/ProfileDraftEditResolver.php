<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Profiles\Models\ProfileDraft;
use App\Profiles\Models\ProfileDraftEdit;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProfileDraftEdit records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProfileDraftEdit>
 *
 * @method ProfileDraftEditResolver one(string $id)
 * @method ProfileDraftEditResolver option(string $id)
 * @method ProfileDraftEditResolver collection(string ...$ids)
 * @method ProfileDraftEditResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection after(ProfileDraft $draft, int $version, int $limit)
 */
class ProfileDraftEditResolver extends ModelResolver
{
    /**
     * @return class-string<ProfileDraftEdit>
     */
    public static function modelClass(): string
    {
        return ProfileDraftEdit::class;
    }

    /**
     * The ProfileDraftEdit records named after.
     *
     * @return ScopedRecordSelection<ProfileDraftEdit>
     */
    protected static function scopeAfter(ProfileDraft $draft, int $version, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->afterVersion($draft, $version)->limit($limit));
    }
}
