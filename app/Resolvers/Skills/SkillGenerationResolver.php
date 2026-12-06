<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Skills\Generated\SkillGenerationResolverMakers;
use App\Skills\Models\SkillGeneration;
use App\Support\Resolver\ModelResolver;

/**
 * The SkillGeneration records a caller may read: every method reads within them.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<SkillGeneration>
 */
abstract class SkillGenerationResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use SkillGenerationResolverMakers<T>
     */
    use SkillGenerationResolverMakers;
}
