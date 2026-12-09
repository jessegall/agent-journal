<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Models\Support\JournalBuilder;
use App\Records\Models\SettingsRecord;
use App\Resolvers\Records\Concerns\SettingsRecordResolverIdeSupport;
use App\Resolvers\Records\Scopes\SettingsRecordResolverScopes;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;

/**
 * The SettingsRecord records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SettingsRecord>
 */
class SettingsRecordResolver extends ModelResolver
{
    use SettingsRecordResolverIdeSupport;
    use SettingsRecordResolverScopes;

    /**
     * The owner's record, read for the runtime of the whole installation and not for any one actor; none while the owner has never stored an override.
     *
     * @return ScopedRecordSelection<SettingsRecord>
     */
    public static function sharedRuntimeForOwner(string $owner): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ownedBy($owner));
    }
}
