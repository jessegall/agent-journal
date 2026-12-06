<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Actors\ActorReference;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Skills\Generated\SkillRequestResolverMakers;
use App\Skills\Models\SkillRequest;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SkillRequest records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in SkillRequestResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<SkillRequest>
 *
 * @method static ScopedRecords<SkillRequest, SkillRequestResolver<SkillRequest> & RecordResolver<SkillRequest>, SkillRequestResolver<Option<SkillRequest>> & OptionResolver<SkillRequest>, SkillRequestResolver<Collection<int, SkillRequest>> & CollectionResolver<SkillRequest>, SkillRequestResolver<LengthAwarePaginator<int, SkillRequest>> & PaginatorResolver<SkillRequest>> earlier(ActorReference $actor, string $requestId)
 */
class SkillRequestResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use SkillRequestResolverMakers<T>
     */
    use SkillRequestResolverMakers;

    /**
     * The actor's earlier write under this request id, or null when it sent none.
     *
     * @return ScopedRecords<SkillRequest, SkillRequestResolver<SkillRequest> & RecordResolver<SkillRequest>, SkillRequestResolver<Option<SkillRequest>> & OptionResolver<SkillRequest>, SkillRequestResolver<Collection<int, SkillRequest>> & CollectionResolver<SkillRequest>, SkillRequestResolver<LengthAwarePaginator<int, SkillRequest>> & PaginatorResolver<SkillRequest>>
     */
    protected static function scopeEarlier(ActorReference $actor, string $requestId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->byActor($actor)->ofRequest($requestId));
    }
}
