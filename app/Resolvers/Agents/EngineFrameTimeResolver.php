<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\EngineFrameTime;
use App\Resolvers\Agents\Generated\EngineFrameTimeResolverMakers;
use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The EngineFrameTime records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in EngineFrameTimeResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<EngineFrameTime>
 *
 * @method static EngineFrameTimeResolver<EngineFrameTime> & RecordResolver<EngineFrameTime> oneById(string $id)
 * @method static EngineFrameTimeResolver<Option<EngineFrameTime>> & OptionResolver<EngineFrameTime> optionalById(string $id)
 * @method static EngineFrameTimeResolver<Collection<int, EngineFrameTime>> & CollectionResolver<EngineFrameTime> manyById(string ...$ids)
 * @method static EngineFrameTimeResolver<LengthAwarePaginator<int, EngineFrameTime>> & PaginatorResolver<EngineFrameTime> pageById(RecordPage $page, string ...$ids)
 * @method static EngineFrameTimeResolver<array<string, CarbonImmutable>> settledAtFor(list<string> $ids)
 */
class EngineFrameTimeResolver extends ModelResolver implements SubjectResolver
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
