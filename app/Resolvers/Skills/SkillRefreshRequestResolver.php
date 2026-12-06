<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Skills\Generated\SkillRefreshRequestResolverMakers;
use App\Skills\Models\SkillRefreshRequest;
use App\Support\Resolver\ModelResolver;

/**
 * The SkillRefreshRequest records a caller may read: every method reads within them.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<SkillRefreshRequest>
 */
abstract class SkillRefreshRequestResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use SkillRefreshRequestResolverMakers<T>
     */
    use SkillRefreshRequestResolverMakers;
}
