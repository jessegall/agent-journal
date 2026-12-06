<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers;

use App\Resolvers\Contracts\TargetResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Domain\Chat\Models\ProcessCard;
use Domain\Chat\Resolvers\Generated\ProcessCardResolverMakers;

/**
 * The ProcessCard records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ProcessCardResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements TargetResolver<ProcessCard>
 *
 * @method ProcessCardResolver oneById(string $id)
 * @method ProcessCardResolver optionalById(string $id)
 * @method ProcessCardResolver manyById(string ...$ids)
 * @method ProcessCardResolver pageById(RecordPage $page, string ...$ids)
 */
class ProcessCardResolver extends ModelResolver implements TargetResolver
{
    /**
     * @use ProcessCardResolverMakers<T>
     */
    use ProcessCardResolverMakers;
}
