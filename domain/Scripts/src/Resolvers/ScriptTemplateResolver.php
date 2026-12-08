<?php

declare(strict_types=1);

namespace Domain\Scripts\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Scripts\Models\ScriptTemplate;
use Domain\Scripts\Resolvers\Concerns\ScriptTemplateResolverIdeSupport;
use Domain\Scripts\Resolvers\Scopes\ScriptTemplateResolverScopes;

/**
 * The ScriptTemplate records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ScriptTemplate>
 */
class ScriptTemplateResolver extends ModelResolver
{
    use ScriptTemplateResolverIdeSupport;
    use ScriptTemplateResolverScopes;
}
