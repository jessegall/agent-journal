<?php

declare(strict_types=1);

namespace App\Resolvers\Scripts;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Scripts\Generated\ScriptTemplateResolverMakers;
use App\Scripts\Models\ScriptTemplate;
use App\Support\Resolver\ModelResolver;

/**
 * The ScriptTemplate records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ScriptTemplateResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ScriptTemplate>
 */
class ScriptTemplateResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ScriptTemplateResolverMakers<T>
     */
    use ScriptTemplateResolverMakers;
}
