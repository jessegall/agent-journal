<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Skills\Generated\SkillReadEntryResolverMakers;
use App\Skills\Models\SkillReadEntry;
use App\Support\Resolver\ModelResolver;

/**
 * The SkillReadEntry records a caller may read: every method reads within them.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<SkillReadEntry>
 */
abstract class SkillReadEntryResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use SkillReadEntryResolverMakers<T>
     */
    use SkillReadEntryResolverMakers;
}
