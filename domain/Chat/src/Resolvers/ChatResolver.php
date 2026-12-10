<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Chat\Exceptions\ChatUnavailable;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\Concerns\ChatResolverIdeSupport;
use Domain\Chat\Resolvers\Scopes\ChatResolverScopes;
use Exception;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\Data\RecordIdentity;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Support\IdListPage;
use Carbon\CarbonImmutable;
use App\Actors\ActorReference;

/**
 * The Chat records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Chat>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static ChatResolver<Chat> one(string $id)
 * @method static ChatResolver<Option<Chat>> option(string $id)
 * @method static ChatResolver<Collection<int, Chat>> collection(string|iterable ...$ids)
 * @method ChatResolver<T> byId(string $id)
 * @method ChatResolver<T> byIds(list<string> $ids)
 * @method ChatResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ChatResolver<T> ignoringMissing()
 * @method ChatResolver<T> withQuestionEntries(string|list<string> ...$ids)
 * @method ChatResolver<T> showingSource(RecordIdentity $source)
 * @method ChatResolver<T> holdingRunCard(string $runId)
 * @method ChatResolver<T> dockingRecord(string $type, string $id)
 * @method ChatResolver<T> conversations()
 * @method ChatResolver<T> withoutScriptEditor()
 * @method ChatResolver<T> newestUpTo(int $limit)
 * @method ChatResolver<T> oldestUpTo(int $limit)
 * @method ChatResolver<T> forInbox(string $inboxId)
 * @method ChatResolver<T> active()
 * @method ChatResolver<T> addressedTo(InboxMemberGroup $members)
 * @method ChatResolver<T> withExactly(InboxMemberGroup $members)
 * @method ChatResolver<T> namedOnIdPage(IdListPage $page)
 * @method ChatResolver<T> withMessagesSentBetween(CarbonImmutable $from, CarbonImmutable $until)
 * @method ChatResolver<T> forwardingFor(ActorReference $actor)
 * @method ChatResolver<T> attachedTo(ActorReference $actor)
 * @method ChatResolver<T> withName(string $name)
 * @method ChatResolver<T> labelHolding(string $words)
 * @method ChatResolver<T> oldestFirst()
 * @method ChatResolver<T> newestFirst()
 * @method ChatResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ChatResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ChatResolver<T> updatedSince(CarbonImmutable $moment)
 * @method ChatResolver<T> forDefaultingAgents(string $agentId)
 * @method ChatResolver<T> forDefaultingUsers(string $userId)
 * @method ChatResolver<T> forDefaultInboxUsers(string $userId)
 * @method ChatResolver<T> forDefaultInboxAgents(string $agentId)
 */
class ChatResolver extends ModelResolver
{
    /**
     * @return class-string<Chat>
     */
    public static function modelClass(): string
    {
        return Chat::class;
    }
    /**
     * A chat that is not there is one the caller is not attached to.
     */
    protected static function missing(string $id): Exception
    {
        return ChatUnavailable::notAttached($id);
    }
}
