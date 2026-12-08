<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Resolvers\Skills\Concerns\SkillRequestResolverIdeSupport;
use App\Resolvers\Skills\Scopes\SkillRequestResolverScopes;
use App\Skills\Models\SkillRequest;
use App\Support\Resolver\ModelResolver;

/**
 * The SkillRequest records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SkillRequest>
 */
class SkillRequestResolver extends ModelResolver
{
    use SkillRequestResolverIdeSupport;
    use SkillRequestResolverScopes;
}
