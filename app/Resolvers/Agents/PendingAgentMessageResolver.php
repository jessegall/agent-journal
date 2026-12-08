<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Actors\ActorReference;
use App\Agents\Models\PendingAgentMessage;
use App\Models\Support\JournalBuilder;
use App\Resolvers\Agents\Scopes\PendingAgentMessageResolverScopes;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The PendingAgentMessage records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, PendingAgentMessage>
 */
class PendingAgentMessageResolver extends ModelResolver
{
    use PendingAgentMessageResolverScopes;

    /**
     * @return class-string<PendingAgentMessage>
     */
    public static function modelClass(): string
    {
        return PendingAgentMessage::class;
    }

    /**
     * The PendingAgentMessage of the id; a missing one is refused by name.
     *
     * @return PendingAgentMessageResolver<PendingAgentMessage>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The PendingAgentMessage of the id, or none.
     *
     * @return PendingAgentMessageResolver<Option<PendingAgentMessage>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every PendingAgentMessage of the ids, in key order; a missing one is refused by name.
     *
     * @return PendingAgentMessageResolver<Collection<int, PendingAgentMessage>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * How many messages wait for the agent.
     *
     * @return PendingAgentMessageResolver<int>
     */
    public static function countFor(ActorReference $agent): self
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
    public static function waitingFor(ActorReference $agent): self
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
    public static function forReceipt(string $receiptKey): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readForReceipt($query, $receiptKey));
    }

    /**
     * @param  JournalBuilder<PendingAgentMessage>  $query
     */
    private static function readForReceipt(JournalBuilder $query, string $receiptKey): PendingAgentMessage|null
    {
        if (! self::hasReceiptPrefix($receiptKey)) {
            return null;
        }

        $prefixLength = strlen(PendingAgentMessage::RECEIPT_PREFIX);
        $id = substr($receiptKey, $prefixLength);

        return $query->whereKey($id)->first();
    }

    private static function hasReceiptPrefix(string $receiptKey): bool
    {
        return str_starts_with($receiptKey, PendingAgentMessage::RECEIPT_PREFIX);
    }
}
