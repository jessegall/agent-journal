<?php

declare(strict_types=1);

namespace App\Resolvers\Scripts;

use App\Scripts\Models\ScriptTemplate;
use App\Support\Resolver\ModelResolver;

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
    /**
     * @return class-string<ScriptTemplate>
     */
    public static function modelClass(): string
    {
        return ScriptTemplate::class;
    }
}
