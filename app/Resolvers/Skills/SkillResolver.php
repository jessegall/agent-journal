<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Skills\Generated\SkillResolverMakers;
use App\Skills\Models\Skill;
use App\Support\Resolver\ModelResolver;

/**
 * The Skill records a caller may read: every method reads within them.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<Skill>
 */
abstract class SkillResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use SkillResolverMakers<T>
     */
    use SkillResolverMakers;
}
