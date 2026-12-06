<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\EngineFrameTime;
use App\Resolvers\Agents\Generated\EngineFrameTimeResolverMakers;
use App\Resolvers\Contracts\TargetResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Carbon\CarbonImmutable;

/**
 * The EngineFrameTime records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in EngineFrameTimeResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements TargetResolver<EngineFrameTime>
 *
 * @method EngineFrameTimeResolver oneById(string $id)
 * @method EngineFrameTimeResolver optionalById(string $id)
 * @method EngineFrameTimeResolver manyById(string ...$ids)
 * @method EngineFrameTimeResolver pageById(RecordPage $page, string ...$ids)
 * @method EngineFrameTimeResolver settledAtFor(list $ids)
 */
class EngineFrameTimeResolver extends ModelResolver implements TargetResolver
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
    protected static function scopeSettledAtFor(array $ids): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readSettledAtFor($query, $ids));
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
