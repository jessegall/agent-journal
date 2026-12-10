<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\IdListPage;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use App\Inboxes\Dtos\InboxMemberGroup;
use Carbon\CarbonImmutable;
use Domain\Chat\Exceptions\ChatUnavailable;
use Domain\Chat\Models\Chat;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Chat records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Chat>
 *
 * Written by php tools/refactor resolver-methods:
 *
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
 *
 * @deprecated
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
     * The record of the id; a missing one is refused by name.
     *
     * @return ChatResolver<Chat>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return ChatResolver<Option<Chat>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ChatResolver<Collection<int, Chat>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ChatResolver<LengthAwarePaginator<int, Chat>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }

    /**
     * A chat that is not there is one the caller is not attached to.
     */
    protected static function missing(string $id): Exception
    {
        return ChatUnavailable::notAttached($id);
    }
}
