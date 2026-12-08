<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Resolvers\Skills\Concerns\SkillRefreshRequestResolverIdeSupport;
use App\Resolvers\Skills\Scopes\SkillRefreshRequestResolverScopes;
use App\Skills\Models\SkillRefreshRequest;
use App\Support\Resolver\ModelResolver;

/**
 * The SkillRefreshRequest records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SkillRefreshRequest>
 */
class SkillRefreshRequestResolver extends ModelResolver
{
    use SkillRefreshRequestResolverIdeSupport;
    use SkillRefreshRequestResolverScopes;
}
