<?php

declare(strict_types=1);

namespace Domain\Scripts\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Scripts\Models\ScriptTemplate;
use Domain\Scripts\Resolvers\Concerns\ScriptTemplateResolverIdeSupport;
use Domain\Scripts\Resolvers\Scopes\ScriptTemplateResolverScopes;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Actors\ActorReference;
use Carbon\CarbonImmutable;

/**
 * The ScriptTemplate records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ScriptTemplate>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static ScriptTemplateResolver<ScriptTemplate> one(string $id)
 * @method static ScriptTemplateResolver<Option<ScriptTemplate>> option(string $id)
 * @method static ScriptTemplateResolver<Collection<int, ScriptTemplate>> collection(string|iterable ...$ids)
 * @method ScriptTemplateResolver<T> byId(string $id)
 * @method ScriptTemplateResolver<T> byIds(list<string> $ids)
 * @method ScriptTemplateResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ScriptTemplateResolver<T> ignoringMissing()
 * @method ScriptTemplateResolver<T> acrossActors()
 * @method ScriptTemplateResolver<T> ownedBy(ActorReference $actor)
 * @method ScriptTemplateResolver<T> byActor(ActorReference $actor)
 * @method ScriptTemplateResolver<T> acrossOwners()
 * @method ScriptTemplateResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ScriptTemplateResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ScriptTemplateResolver<T> oldestFirst()
 * @method ScriptTemplateResolver<T> newestFirst()
 * @method ScriptTemplateResolver<T> updatedSince(CarbonImmutable $moment)
 */
class ScriptTemplateResolver extends ModelResolver
{
    /**
     * @return class-string<ScriptTemplate>
     */
    public static function modelClass(): string
    {
        return ScriptTemplate::class;
    }
}
