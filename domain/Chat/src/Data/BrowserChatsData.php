<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Session\Session;

/**
 * The chats one browser has open, as its session keeps them: which it opened last first, and which it closed.
 */
final class BrowserChatsData extends JournalData
{
    private const string SESSION_KEY = 'chat.open';

    /**
     * How many closed chats are kept, the newest first: only one the user joined since the browser began can come back.
     */
    private const int CLOSED_LIMIT = 100;

    /**
     * @param  string  $actorId  whose chats they are
     * @param  CarbonImmutable  $since  when the browser opened its first chat
     * @param  list<string>  $openIds  the one opened last first
     * @param  list<string>  $closedIds  the one closed last first
     */
    public function __construct(
        public readonly string $actorId,
        public readonly CarbonImmutable $since,
        public readonly array $openIds,
        public readonly array $closedIds = [],
    ) {}

    /**
     * What the session keeps of the actor's chats; none before the browser opened or closed one.
     *
     * @param  Session  $session
     * @param  string  $actorId
     * @return Option<self>
     */
    public static function fromSession(Session $session, string $actorId): Option
    {
        return Option::fromValue($session->get(self::SESSION_KEY))
            ->map(self::from(...))
            ->filter(static fn (self $chats): bool => $chats->actorId === $actorId);
    }

    /**
     * The same chats, the given one opened last.
     */
    public function withOpened(string $chatId): self
    {
        $openIds = [$chatId, ...array_diff($this->openIds, [$chatId])];

        return new self($this->actorId, $this->since, $openIds, $this->closedWithout($chatId));
    }

    /**
     * The same chats without the given ones.
     */
    public function withClosed(string ...$chatIds): self
    {
        $openIds = array_values(array_diff($this->openIds, $chatIds));
        $closedIds = array_values(array_unique([...$chatIds, ...$this->closedIds]));

        return new self($this->actorId, $this->since, $openIds, array_slice($closedIds, 0, self::CLOSED_LIMIT));
    }

    /**
     * Whether the browser has the chat open: one it opened, or one the user joined since and it did not close.
     *
     * @param  string  $chatId
     * @param  Option<CarbonInterface>  $joinedAt
     * @return bool
     */
    public function hasOpen(string $chatId, Option $joinedAt): bool
    {
        if (in_array($chatId, $this->openIds, true)) {
            return true;
        }

        return ! in_array($chatId, $this->closedIds, true)
            && $joinedAt->filter(fn (CarbonInterface $at): bool => $at->greaterThan($this->since))->isDefined();
    }

    /**
     * Keeps the chats with the session.
     */
    public function keepIn(Session $session): void
    {
        $session->put(self::SESSION_KEY, $this->toArray());
    }

    /**
     * The closed chats but the given one.
     *
     * @param  string  $chatId
     * @return list<string>
     */
    private function closedWithout(string $chatId): array
    {
        return array_values(array_diff($this->closedIds, [$chatId]));
    }
}
