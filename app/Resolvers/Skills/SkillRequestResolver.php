<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Resolvers\Skills\Scopes\SkillRequestResolverScopes;
use App\Skills\Models\SkillRequest;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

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
    use SkillRequestResolverScopes;

    /**
     * @return class-string<SkillRequest>
     */
    public static function modelClass(): string
    {
        return SkillRequest::class;
    }

    /**
     * The SkillRequest of the id; a missing one is refused by name.
     *
     * @return SkillRequestResolver<SkillRequest>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The SkillRequest of the id, or none.
     *
     * @return SkillRequestResolver<Option<SkillRequest>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every SkillRequest of the ids, in key order; a missing one is refused by name.
     *
     * @return SkillRequestResolver<Collection<int, SkillRequest>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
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
