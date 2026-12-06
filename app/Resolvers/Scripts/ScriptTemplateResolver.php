<?php

declare(strict_types=1);

namespace App\Resolvers\Scripts;

use App\Resolvers\Contracts\TargetResolver;
use App\Resolvers\Scripts\Generated\ScriptTemplateResolverMakers;
use App\Scripts\Models\ScriptTemplate;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;

/**
 * The ScriptTemplate records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ScriptTemplateResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements TargetResolver<ScriptTemplate>
 *
 * @method ScriptTemplateResolver oneById(string $id)
 * @method ScriptTemplateResolver optionalById(string $id)
 * @method ScriptTemplateResolver manyById(string ...$ids)
 * @method ScriptTemplateResolver pageById(RecordPage $page, string ...$ids)
 */
class ScriptTemplateResolver extends ModelResolver implements TargetResolver
{
    /**
     * @use ScriptTemplateResolverMakers<T>
     */
    use ScriptTemplateResolverMakers;
}
