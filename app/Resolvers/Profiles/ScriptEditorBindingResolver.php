<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Profiles\Models\ScriptEditorBinding;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Profiles\Generated\ScriptEditorBindingResolverMakers;
use App\Support\Resolver\ModelResolver;

/**
 * The ScriptEditorBinding records a caller may read: every method reads within them.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ScriptEditorBinding>
 */
abstract class ScriptEditorBindingResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ScriptEditorBindingResolverMakers<T>
     */
    use ScriptEditorBindingResolverMakers;
}
