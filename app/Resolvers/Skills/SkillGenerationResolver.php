<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Resolvers\Skills\Concerns\SkillGenerationResolverIdeSupport;
use App\Resolvers\Skills\Scopes\SkillGenerationResolverScopes;
use App\Skills\Models\SkillGeneration;
use App\Support\Resolver\ModelResolver;

/**
 * The SkillGeneration records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SkillGeneration>
 */
class SkillGenerationResolver extends ModelResolver
{
    use SkillGenerationResolverIdeSupport;
    use SkillGenerationResolverScopes;
}
