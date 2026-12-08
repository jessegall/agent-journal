<?php

declare(strict_types=1);

namespace Domain\Scripts\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Scripts\Models\ScriptEditor;
use Domain\Scripts\Resolvers\Concerns\ScriptEditorResolverIdeSupport;
use Domain\Scripts\Resolvers\Scopes\ScriptEditorResolverScopes;

/**
 * The script editor records a caller may read: every method reads within them. The standard makers stand on
 * ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ScriptEditor>
 */
class ScriptEditorResolver extends ModelResolver
{
    use ScriptEditorResolverIdeSupport;
    use ScriptEditorResolverScopes;
}
