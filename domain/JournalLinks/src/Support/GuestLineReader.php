<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Actors\ActorResolver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\MessageKeyFilter;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\JournalLinks\Dto\NewGuestLine;

/**
 * Says what a guest of a chat may read of a message: what a person typed on the page of the chat, and an agent's answer
 * to such a message. Nothing else leaves.
 */
final readonly class GuestLineReader
{
    public function __construct(
        private InboxesApi $inboxes,
        private AgentsApi $agents,
        private ActorResolver $actors,
    ) {}

    /**
     * The line of the message; none when a guest may not read it.
     *
     * @param  MessageContract  $message
     * @return Option<NewGuestLine>
     */
    public function lineOf(MessageContract $message): Option
    {
        if (! self::mayLeave($message)) {
            return new None();
        }

        $body = OutgoingText::of($message->body);
        $asked = $this->originalsOf($message);

        if ($asked === []) {
            return new None();
        }

        $lowest = self::lowestOf($asked);
        $seen = array_map(static fn (MessageContract $one): array => $one->seenIds, $asked);
        $seenIds = array_values(array_intersect(...$seen));

        return new Some(new NewGuestLine(
            $message->inboxId,
            $message->id,
            $message->number,
            $lowest->id,
            $lowest->number,
            $this->actors->actorOf($message->actorId)->name(),
            $body,
            $message->createdAt,
            $seenIds,
            (int) $message->createdAt->getPreciseTimestamp(6),
        ));
    }

    /**
     * The messages that let this one leave: itself when a person typed it on the page, else all those it answers. None
     * when one of them may not leave.
     *
     * @param  MessageContract  $message
     * @return list<MessageContract>
     */
    private function originalsOf(MessageContract $message): array
    {
        if ($message->isFromPage) {
            return [$message];
        }

        $askedIds = [...$message->turnIds, ...$message->repliesToMessageId];
        $askedIds = array_values(array_unique($askedIds));

        if ($message->turnIds === [] || ! $this->isAgent($message->actorId)) {
            return [];
        }

        $inboxId = $message->inboxId;
        $asked = [];

        foreach ($askedIds as $askedId) {
            foreach ($this->inboxes->findMessageById($askedId) as $one) {
                if ($one->inboxId === $inboxId && $one->isFromPage && self::mayLeave($one)) {
                    $asked[] = $one;
                }
            }
        }

        if (count($asked) !== count($askedIds)) {
            return [];
        }

        return $asked;
    }

    /**
     * The one of the messages that was written first.
     *
     * @param  non-empty-list<MessageContract>  $messages
     * @return MessageContract
     */
    private static function lowestOf(array $messages): MessageContract
    {
        usort($messages, static fn (MessageContract $a, MessageContract $b): int => $a->number <=> $b->number);

        return $messages[0];
    }

    /**
     * Whether the message is plain words a guest may see: no key in it, not written in passing and not sent to many.
     */
    private static function mayLeave(MessageContract $message): bool
    {
        $body = OutgoingText::of($message->body);

        if (Option::fromValue($body)->isEmpty() || ! MessageKeyFilter::allows($body)) {
            return false;
        }

        return ! $message->isNarration && $message->bulkId->isEmpty();
    }

    /**
     * Whether the actor is an agent.
     */
    private function isAgent(string $actorId): bool
    {
        return $this->agents->findMany(AgentFilters::forActors([$actorId])->limit(1))->isNotEmpty();
    }
}
