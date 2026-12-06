<?php

declare(strict_types=1);

namespace App\Resolvers\Messages;

use App\Messages\Contracts\MessageParticipant;
use App\Messages\Models\Message;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Messages\Generated\MessageResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Message records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in MessageResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<Message>
 *
 * @method static ScopedRecords<Message, MessageResolver<Message> & RecordResolver<Message>, MessageResolver<Option<Message>> & OptionResolver<Message>, MessageResolver<Collection<int, Message>> & CollectionResolver<Message>, MessageResolver<LengthAwarePaginator<int, Message>> & PaginatorResolver<Message>> sentBetween(CarbonImmutable $from, CarbonImmutable $until, int $limit)
 * @method static ScopedRecords<Message, MessageResolver<Message> & RecordResolver<Message>, MessageResolver<Option<Message>> & OptionResolver<Message>, MessageResolver<Collection<int, Message>> & CollectionResolver<Message>, MessageResolver<LengthAwarePaginator<int, Message>> & PaginatorResolver<Message>> unreadIn(string $inboxId, MessageParticipant $reader, int $limit)
 * @method static ScopedRecords<Message, MessageResolver<Message> & RecordResolver<Message>, MessageResolver<Option<Message>> & OptionResolver<Message>, MessageResolver<Collection<int, Message>> & CollectionResolver<Message>, MessageResolver<LengthAwarePaginator<int, Message>> & PaginatorResolver<Message>> unreadPage(string $inboxId, MessageParticipant $reader, list<string> $ids)
 * @method static ScopedRecords<Message, MessageResolver<Message> & RecordResolver<Message>, MessageResolver<Option<Message>> & OptionResolver<Message>, MessageResolver<Collection<int, Message>> & CollectionResolver<Message>, MessageResolver<LengthAwarePaginator<int, Message>> & PaginatorResolver<Message>> grantedReply(MessageParticipant $reader, string $inboxId, string $messageId)
 */
class MessageResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use MessageResolverMakers<T>
     */
    use MessageResolverMakers;

    /**
     * The newest messages sent in the window, in any inbox, newest first.
     *
     * @return ScopedRecords<Message, MessageResolver<Message> & RecordResolver<Message>, MessageResolver<Option<Message>> & OptionResolver<Message>, MessageResolver<Collection<int, Message>> & CollectionResolver<Message>, MessageResolver<LengthAwarePaginator<int, Message>> & PaginatorResolver<Message>>
     */
    protected static function scopeSentBetween(CarbonImmutable $from, CarbonImmutable $until, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->sentBetween($from, $until)->newestNumberFirst()->limit($limit));
    }

    /**
     * The Message records named unreadIn.
     *
     * @return ScopedRecords<Message, MessageResolver<Message> & RecordResolver<Message>, MessageResolver<Option<Message>> & OptionResolver<Message>, MessageResolver<Collection<int, Message>> & CollectionResolver<Message>, MessageResolver<LengthAwarePaginator<int, Message>> & PaginatorResolver<Message>>
     */
    protected static function scopeUnreadIn(string $inboxId, MessageParticipant $reader, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->inInbox($inboxId)->unreadBy($reader)->limit($limit));
    }

    /**
     * The Message records named unreadPage.
     *
     * @param  list<string>  $ids
     * @return ScopedRecords<Message, MessageResolver<Message> & RecordResolver<Message>, MessageResolver<Option<Message>> & OptionResolver<Message>, MessageResolver<Collection<int, Message>> & CollectionResolver<Message>, MessageResolver<LengthAwarePaginator<int, Message>> & PaginatorResolver<Message>>
     */
    protected static function scopeUnreadPage(string $inboxId, MessageParticipant $reader, array $ids): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->inInbox($inboxId)->unreadBy($reader)->whereKey($ids)
            ->reorder('id'));
    }

    /**
     * The Message records named grantedReply.
     *
     * @return ScopedRecords<Message, MessageResolver<Message> & RecordResolver<Message>, MessageResolver<Option<Message>> & OptionResolver<Message>, MessageResolver<Collection<int, Message>> & CollectionResolver<Message>, MessageResolver<LengthAwarePaginator<int, Message>> & PaginatorResolver<Message>>
     */
    protected static function scopeGrantedReply(MessageParticipant $reader, string $inboxId, string $messageId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->inInbox($inboxId)->grantedUnansweredBy($reader)->whereKey($messageId));
    }
}
