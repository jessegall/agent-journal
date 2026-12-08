<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resolvers\Concerns\ProfileResolverIdeSupport;
use Domain\Profiles\Resolvers\Scopes\ProfileResolverScopes;

/**
 * The Profile records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Profile>
 */
class ProfileResolver extends ModelResolver
{
    use ProfileResolverIdeSupport;
    use ProfileResolverScopes;
}
