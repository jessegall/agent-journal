<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Support;

use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Actors\JournalActor;
use App\Engine\Bus\MessageCollector;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Domain\Core\Inboxes\Contracts\AgentMessageGuard;
use Domain\Core\Inboxes\Events\AgentMessageRefused;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Asks the guards of other domains before an agent writes, makes an inbox or adds someone to one.
 */
#[Scoped]
final readonly class AgentMessageGate
{
    public function __construct(
        private Journal $journal,
        private UserReader $users,
        private OutsiderPlaces $places,
        private MessageCollector $messages,
        private Dispatcher $events,
    ) {}

    /**
     * Refuses the message when a guard does, with the guard's words.
     *
     * @param  string  $writerId
     * @param  string  $inboxId
     * @param  string  $body
     * @param  bool  $isAnswered  whether the agent reads the refusal as the answer of its call
     */
    public function assertMayWrite(string $writerId, string $inboxId, string $body, bool $isAnswered = false): void
    {
        foreach ($this->refusalFrom($writerId, self::refusalToWrite(?, $writerId, $inboxId)) as $reason) {
            $this->refuse(new AgentMessageRefused(
                $writerId,
                $reason,
                $isAnswered,
                self::membersOf($inboxId),
                new Some($inboxId),
                new Some($body),
            ));
        }
    }

    /**
     * Refuses the new inbox when a guard does.
     *
     * @param  string  $writerId
     * @param  list<string>  $memberIds
     * @param  bool  $isAnswered
     * @param  Option<string>  $body  the first words for the inbox, when it is made to write them
     */
    public function assertMayOpen(
        string $writerId,
        array $memberIds,
        bool $isAnswered = false,
        Option $body = new None(),
    ): void {
        foreach ($this->refusalFrom($writerId, self::refusalToOpen(?, $writerId, $memberIds)) as $reason) {
            $this->refuse(new AgentMessageRefused($writerId, $reason, $isAnswered, $memberIds, body: $body));
        }
    }

    /**
     * Refuses the new member when a guard does.
     */
    public function assertMayAdd(string $writerId, string $inboxId, string $memberId): void
    {
        foreach ($this->refusalFrom($writerId, self::refusalToAdd(?, $writerId, $inboxId, $memberId)) as $reason) {
            $memberIds = [...self::membersOf($inboxId), $memberId];

            $this->refuse(new AgentMessageRefused($writerId, $reason, true, $memberIds, new Some($inboxId)));
        }
    }

    /**
     * Whether the writer is an agent of this journal.
     */
    public function isAgent(string $writerId): bool
    {
        return ! JournalActor::hasId($writerId)
            && ! in_array($writerId, $this->users->ids(), true)
            && ! $this->places->isOutsider($writerId);
    }

    /**
     * What the first guard that refuses says; none for a user, the journal or someone of another journal.
     *
     * @param  string  $writerId
     * @param  Closure(AgentMessageGuard): Option<string>  $ask
     * @return Option<string>
     */
    private function refusalFrom(string $writerId, Closure $ask): Option
    {
        $guards = $this->journal->extensions()->implementing(AgentMessageGuard::class)->make();

        if ($guards === [] || ! $this->isAgent($writerId)) {
            return new None();
        }

        foreach ($guards as $guard) {
            foreach ($ask($guard) as $reason) {
                return new Some($reason);
            }
        }

        return new None();
    }

    /**
     * Who is in the inbox, read only for a refusal.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    private static function membersOf(string $inboxId): array
    {
        return Inbox::findById($inboxId)
            ->map(static fn (Inbox $inbox): array => $inbox->memberActorIds())
            ->getOrElse([]);
    }

    /**
     * Raises the refusal, which the running command sends also when it fails, and refuses.
     */
    private function refuse(AgentMessageRefused $refused): never
    {
        if ($this->messages->isOpen()) {
            $this->messages->collect($refused);
        } else {
            $this->events->dispatch($refused);
        }

        throw InboxRefused::heldBack($refused->reason);
    }

    /**
     * The guard's words against the message, when it refuses it.
     *
     * @param  AgentMessageGuard  $guard
     * @param  string  $writerId
     * @param  string  $inboxId
     * @return Option<string>
     */
    private static function refusalToWrite(AgentMessageGuard $guard, string $writerId, string $inboxId): Option
    {
        return $guard->refusalOf($writerId, $inboxId);
    }

    /**
     * The guard's words against the new inbox, when it refuses it.
     *
     * @param  AgentMessageGuard  $guard
     * @param  string  $writerId
     * @param  list<string>  $memberIds
     * @return Option<string>
     */
    private static function refusalToOpen(AgentMessageGuard $guard, string $writerId, array $memberIds): Option
    {
        return $guard->refusalToOpen($writerId, $memberIds);
    }

    /**
     * The guard's words against the new member, when it refuses it.
     *
     * @param  AgentMessageGuard  $guard
     * @param  string  $writerId
     * @param  string  $inboxId
     * @param  string  $memberId
     * @return Option<string>
     */
    private static function refusalToAdd(
        AgentMessageGuard $guard,
        string $writerId,
        string $inboxId,
        string $memberId,
    ): Option {
        return $guard->refusalToAdd($writerId, $inboxId, $memberId);
    }
}
