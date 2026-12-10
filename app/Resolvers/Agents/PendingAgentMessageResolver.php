<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\PendingAgentMessage;
use App\Resolvers\Agents\Concerns\PendingAgentMessageResolverIdeSupport;
use App\Resolvers\Agents\Scopes\PendingAgentMessageResolverScopes;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Actors\ActorReference;
use Carbon\CarbonImmutable;

/**
 * The PendingAgentMessage records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, PendingAgentMessage>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static PendingAgentMessageResolver<PendingAgentMessage> one(string $id)
 * @method static PendingAgentMessageResolver<Option<PendingAgentMessage>> option(string $id)
 * @method static PendingAgentMessageResolver<Collection<int, PendingAgentMessage>> collection(string|iterable ...$ids)
 * @method PendingAgentMessageResolver<T> byId(string $id)
 * @method PendingAgentMessageResolver<T> byIds(list<string> $ids)
 * @method PendingAgentMessageResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method PendingAgentMessageResolver<T> ignoringMissing()
 * @method PendingAgentMessageResolver<T> acrossActors()
 * @method PendingAgentMessageResolver<T> ownedBy(ActorReference $actor)
 * @method PendingAgentMessageResolver<T> byActor(ActorReference $actor)
 * @method PendingAgentMessageResolver<T> acrossOwners()
 * @method PendingAgentMessageResolver<T> createdBefore(CarbonImmutable $moment)
 * @method PendingAgentMessageResolver<T> createdAfter(CarbonImmutable $moment)
 * @method PendingAgentMessageResolver<T> oldestFirst()
 * @method PendingAgentMessageResolver<T> newestFirst()
 * @method PendingAgentMessageResolver<T> updatedSince(CarbonImmutable $moment)
 */
class PendingAgentMessageResolver extends ModelResolver
{
    /**
     * @return class-string<PendingAgentMessage>
     */
    public static function modelClass(): string
    {
        return PendingAgentMessage::class;
    }
}
