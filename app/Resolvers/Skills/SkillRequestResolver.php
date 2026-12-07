<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Actors\ActorReference;
use App\Skills\Models\SkillRequest;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SkillRequest records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SkillRequest>
 *
 * @method SkillRequestResolver<SkillRequest> one(string $id)
 * @method SkillRequestResolver<Option<SkillRequest>> option(string $id)
 * @method SkillRequestResolver collection(string ...$ids)
 * @method SkillRequestResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forActorRequest(ActorReference $actor, string $requestId)
 *
 * @phpstan-method SkillRequestResolver<Collection<int, SkillRequest>> collection(string ...$ids)
 * @phpstan-method SkillRequestResolver<LengthAwarePaginator<int, SkillRequest>> paginator(RecordPage $page, string ...$ids)
 */
class SkillRequestResolver extends ModelResolver
{
    /**
     * @return class-string<SkillRequest>
     */
    public static function modelClass(): string
    {
        return SkillRequest::class;
    }

    /**
     * The actor's earlier write under this request id, or null when it sent none.
     *
     * @return ScopedRecordSelection<SkillRequest>
     */
    protected static function scopeForActorRequest(ActorReference $actor, string $requestId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->byActor($actor)->ofRequest($requestId));
    }
}
