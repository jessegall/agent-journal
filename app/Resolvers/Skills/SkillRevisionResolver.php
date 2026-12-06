<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Skills\Generated\SkillRevisionResolverMakers;
use App\Skills\Models\SkillRevision;
use App\Support\Resolver\ModelResolver;

/**
 * The SkillRevision records a caller may read: every method reads within them.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<SkillRevision>
 */
abstract class SkillRevisionResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use SkillRevisionResolverMakers<T>
     */
    use SkillRevisionResolverMakers;
}
