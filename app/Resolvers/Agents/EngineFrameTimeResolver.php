<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\EngineFrameTime;
use App\Resolvers\Agents\Generated\EngineFrameTimeResolverMakers;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;

/**
 * The EngineFrameTime records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in EngineFrameTimeResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<EngineFrameTime>
 */
class EngineFrameTimeResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use EngineFrameTimeResolverMakers<T>
     */
    use EngineFrameTimeResolverMakers;

    /**
     * The settled time of each frame that has one, by frame id, in one read.
     *
     * @param  list<string>  $ids
     * @return EngineFrameTimeResolver<array<string, CarbonImmutable>>
     */
    public static function settledAtFor(array $ids): self
    {
        return new self(static fn (JournalBuilder $query) => self::readSettledAtFor($query, $ids));
    }

    /**
     * @param  JournalBuilder<EngineFrameTime>  $query
     * @param  list<string>  $ids
     * @return array<string, CarbonImmutable>
     */
    private static function readSettledAtFor(JournalBuilder $query, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return $query->ofFrames($ids)->get()
            ->mapWithKeys(fn (EngineFrameTime $time) => [$time->frame_id => $time->settled_at])
            ->all();
    }
}
