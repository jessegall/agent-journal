<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Records\Models\GlobalGroup;
use App\Resolvers\Contracts\TargetResolver;
use App\Resolvers\Records\Generated\GlobalGroupResolverMakers;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;

/**
 * The GlobalGroup records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in GlobalGroupResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements TargetResolver<GlobalGroup>
 *
 * @method GlobalGroupResolver oneById(string $id)
 * @method GlobalGroupResolver optionalById(string $id)
 * @method GlobalGroupResolver manyById(string ...$ids)
 * @method GlobalGroupResolver pageById(RecordPage $page, string ...$ids)
 */
class GlobalGroupResolver extends ModelResolver implements TargetResolver
{
    /**
     * @use GlobalGroupResolverMakers<T>
     */
    use GlobalGroupResolverMakers;
}
