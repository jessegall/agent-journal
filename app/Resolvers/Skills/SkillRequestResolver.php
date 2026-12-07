<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Actors\ActorReference;
use App\Skills\Models\SkillRequest;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;

/**
 * The SkillRequest records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SkillRequest>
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
    public static function forActorRequest(ActorReference $actor, string $requestId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->byActor($actor)->ofRequest($requestId));
    }
}
