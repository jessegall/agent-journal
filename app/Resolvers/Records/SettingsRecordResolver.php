<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Records\Models\SettingsRecord;
use App\Resolvers\Records\Concerns\SettingsRecordResolverIdeSupport;
use App\Resolvers\Records\Scopes\SettingsRecordResolverScopes;
use App\Support\Resolver\ModelResolver;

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
}
