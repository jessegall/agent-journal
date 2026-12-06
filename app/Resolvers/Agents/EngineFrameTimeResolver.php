<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\EngineFrameTime;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Carbon\CarbonImmutable;

/**
 * The EngineFrameTime records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, EngineFrameTime>
 *
 * @method EngineFrameTimeResolver one(string $id)
 * @method EngineFrameTimeResolver option(string $id)
 * @method EngineFrameTimeResolver collection(string ...$ids)
 * @method EngineFrameTimeResolver paginator(RecordPage $page, string ...$ids)
 * @method EngineFrameTimeResolver settledAtFor(list $ids)
 */
class EngineFrameTimeResolver extends ModelResolver
{
    /**
     * @return class-string<EngineFrameTime>
     */
    public static function modelClass(): string
    {
        return EngineFrameTime::class;
    }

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
