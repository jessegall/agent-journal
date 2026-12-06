<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Skills\Generated\DisabledSkillResolverMakers;
use App\Skills\Models\DisabledSkill;
use App\Support\Resolver\ModelResolver;

/**
 * The DisabledSkill records a caller may read: every method reads within them.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<DisabledSkill>
 */
abstract class DisabledSkillResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use DisabledSkillResolverMakers<T>
     */
    use DisabledSkillResolverMakers;
}
