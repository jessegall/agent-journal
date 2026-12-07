<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Actors\ActorReference;
use App\Agents\Models\PendingAgentMessage;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The PendingAgentMessage records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, PendingAgentMessage>
 *
 * @method PendingAgentMessageResolver<PendingAgentMessage> one(string $id)
 * @method PendingAgentMessageResolver<Option<PendingAgentMessage>> option(string $id)
 * @method PendingAgentMessageResolver collection(string ...$ids)
 * @method PendingAgentMessageResolver paginator(RecordPage $page, string ...$ids)
 * @method PendingAgentMessageResolver<int> countFor(ActorReference $agent)
 * @method PendingAgentMessageResolver<list<PendingAgentMessage>> waitingFor(ActorReference $agent)
 * @method PendingAgentMessageResolver<PendingAgentMessage|null> forReceipt(string $receiptKey)
 *
 * @phpstan-method PendingAgentMessageResolver<Collection<int, PendingAgentMessage>> collection(string ...$ids)
 * @phpstan-method PendingAgentMessageResolver<LengthAwarePaginator<int, PendingAgentMessage>> paginator(RecordPage $page, string ...$ids)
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

    /**
     * How many messages wait for the agent.
     *
     * @return PendingAgentMessageResolver<int>
     */
    protected static function scopeCountFor(ActorReference $agent): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readCountFor($query, $agent));
    }

    /**
     * @param  JournalBuilder<PendingAgentMessage>  $query
     */
    private static function readCountFor(JournalBuilder $query, ActorReference $agent): int
    {
        return $query->ownedBy($agent)->count();
    }

    /**
     * The messages waiting for the agent, oldest first and locked, as many as one hook hands over.
     *
     * @return PendingAgentMessageResolver<list<PendingAgentMessage>>
     */
    protected static function scopeWaitingFor(ActorReference $agent): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readWaitingFor($query, $agent));
    }

    /**
     * @param  JournalBuilder<PendingAgentMessage>  $query
     * @return list<PendingAgentMessage>
     */
    private static function readWaitingFor(JournalBuilder $query, ActorReference $agent): array
    {
        $messages = $query
            ->ownedBy($agent)
            ->byCreatedAt()
            ->limit(PendingAgentMessage::DELIVERY_LIMIT)
            ->get();

        return array_values($messages->all());
    }

    /**
     * The waiting message a receipt key names, locked; none for a key of anything else or a message already consumed.
     *
     * @return PendingAgentMessageResolver<PendingAgentMessage|null>
     */
    protected static function scopeForReceipt(string $receiptKey): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readForReceipt($query, $receiptKey));
    }

    /**
     * @param  JournalBuilder<PendingAgentMessage>  $query
     */
    private static function readForReceipt(JournalBuilder $query, string $receiptKey): PendingAgentMessage|null
    {
        if (! str_starts_with($receiptKey, PendingAgentMessage::RECEIPT_PREFIX)) {
            return null;
        }

        $prefixLength = strlen(PendingAgentMessage::RECEIPT_PREFIX);
        $id = substr($receiptKey, $prefixLength);

        return $query->whereKey($id)->first();
    }
}
