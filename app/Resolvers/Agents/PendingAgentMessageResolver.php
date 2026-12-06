<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Actors\ActorReference;
use App\Agents\Models\PendingAgentMessage;
use App\Resolvers\Agents\Generated\PendingAgentMessageResolverMakers;
use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The PendingAgentMessage records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in PendingAgentMessageResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<PendingAgentMessage>
 *
 * @method static PendingAgentMessageResolver<PendingAgentMessage> & RecordResolver<PendingAgentMessage> oneById(string $id)
 * @method static PendingAgentMessageResolver<Option<PendingAgentMessage>> & OptionResolver<PendingAgentMessage> optionalById(string $id)
 * @method static PendingAgentMessageResolver<Collection<int, PendingAgentMessage>> & CollectionResolver<PendingAgentMessage> manyById(string ...$ids)
 * @method static PendingAgentMessageResolver<LengthAwarePaginator<int, PendingAgentMessage>> & PaginatorResolver<PendingAgentMessage> pageById(RecordPage $page, string ...$ids)
 * @method static PendingAgentMessageResolver<int> countFor(ActorReference $agent)
 * @method static PendingAgentMessageResolver<list<PendingAgentMessage>> lockedWaitingFor(ActorReference $agent)
 * @method static PendingAgentMessageResolver<PendingAgentMessage|null> lockedForReceipt(string $receiptKey)
 */
class PendingAgentMessageResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use PendingAgentMessageResolverMakers<T>
     */
    use PendingAgentMessageResolverMakers;

    /**
     * How many messages wait for the agent.
     *
     * @return PendingAgentMessageResolver<int>
     */
    protected static function scopeCountFor(ActorReference $agent): self
    {
        return new self(static fn (JournalBuilder $query) => self::readCountFor($query, $agent));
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
    protected static function scopeLockedWaitingFor(ActorReference $agent): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLockedWaitingFor($query, $agent));
    }

    /**
     * @param  JournalBuilder<PendingAgentMessage>  $query
     * @return list<PendingAgentMessage>
     */
    private static function readLockedWaitingFor(JournalBuilder $query, ActorReference $agent): array
    {
        $messages = $query->locked()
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
    protected static function scopeLockedForReceipt(string $receiptKey): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLockedForReceipt($query, $receiptKey));
    }

    /**
     * @param  JournalBuilder<PendingAgentMessage>  $query
     */
    private static function readLockedForReceipt(JournalBuilder $query, string $receiptKey): PendingAgentMessage|null
    {
        if (! str_starts_with($receiptKey, PendingAgentMessage::RECEIPT_PREFIX)) {
            return null;
        }

        $prefixLength = strlen(PendingAgentMessage::RECEIPT_PREFIX);
        $id = substr($receiptKey, $prefixLength);

        return $query->locked()->whereKey($id)->first();
    }
}
