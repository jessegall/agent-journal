<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Skills\Generated\ProfileSkillResolverMakers;
use App\Skills\Models\ProfileSkill;
use App\Support\Resolver\ModelResolver;

/**
 * The ProfileSkill records a caller may read: every method reads within them.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ProfileSkill>
 */
abstract class ProfileSkillResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ProfileSkillResolverMakers<T>
     */
    use ProfileSkillResolverMakers;
}
