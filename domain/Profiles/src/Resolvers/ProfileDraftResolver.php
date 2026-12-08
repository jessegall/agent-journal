<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Profiles\Models\ProfileDraft;
use Domain\Profiles\Resolvers\Concerns\ProfileDraftResolverIdeSupport;
use Domain\Profiles\Resolvers\Scopes\ProfileDraftResolverScopes;

/**
 * The ProfileDraft records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProfileDraft>
 */
class ProfileDraftResolver extends ModelResolver
{
    use ProfileDraftResolverIdeSupport;
    use ProfileDraftResolverScopes;
}
