<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Actors\ActorReference;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Skills\Generated\SkillRequestResolverMakers;
use App\Skills\Models\SkillRequest;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @implements SubjectResolver<SkillRequest>
 *
 * @method static SkillRequestResolver<SkillRequest> & RecordResolver<SkillRequest> oneById(string $id)
 * @method static SkillRequestResolver<Option<SkillRequest>> & OptionResolver<SkillRequest> optionalById(string $id)
 * @method static SkillRequestResolver<Collection<int, SkillRequest>> & CollectionResolver<SkillRequest> manyById(string ...$ids)
 * @method static SkillRequestResolver<LengthAwarePaginator<int, SkillRequest>> & PaginatorResolver<SkillRequest> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<SkillRequest, SkillRequestResolver<SkillRequest> & RecordResolver<SkillRequest>, SkillRequestResolver<Option<SkillRequest>> & OptionResolver<SkillRequest>, SkillRequestResolver<Collection<int, SkillRequest>> & CollectionResolver<SkillRequest>, SkillRequestResolver<LengthAwarePaginator<int, SkillRequest>> & PaginatorResolver<SkillRequest>> forActorRequest(ActorReference $actor, string $requestId)
 */
class SkillRequestResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use SkillRequestResolverMakers<T>
     */
    use SkillRequestResolverMakers;

    /**
     * The actor's earlier write under this request id, or null when it sent none.
     *
     * @return ScopedRecordSelection<SkillRequest, SkillRequestResolver<SkillRequest> & RecordResolver<SkillRequest>, SkillRequestResolver<Option<SkillRequest>> & OptionResolver<SkillRequest>, SkillRequestResolver<Collection<int, SkillRequest>> & CollectionResolver<SkillRequest>, SkillRequestResolver<LengthAwarePaginator<int, SkillRequest>> & PaginatorResolver<SkillRequest>>
     */
    protected static function scopeForActorRequest(ActorReference $actor, string $requestId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->byActor($actor)->ofRequest($requestId));
    }
}
