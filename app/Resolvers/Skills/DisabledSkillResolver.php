<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Resolvers\Skills\Concerns\DisabledSkillResolverIdeSupport;
use App\Resolvers\Skills\Scopes\DisabledSkillResolverScopes;
use App\Skills\Models\DisabledSkill;
use App\Support\Resolver\ModelResolver;

/**
 * The DisabledSkill records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, DisabledSkill>
 */
class DisabledSkillResolver extends ModelResolver
{
    use DisabledSkillResolverIdeSupport;
    use DisabledSkillResolverScopes;
}
