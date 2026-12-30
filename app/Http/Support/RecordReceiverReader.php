<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Dto\RecordReceiver;
use App\Http\Pages\Contracts\RecordReceiverSource;
use Closure;

/**
 * Reads the agents a user can give a record to or share one with, each with the chat it works in.
 */
final readonly class RecordReceiverReader
{
    public function __construct(private Journal $journal, private OwnerGroupReader $ownerGroups) {}

    /**
     * Every agent the enabled domains offer the viewer, those without a chat last.
     *
     * @return list<RecordReceiver>
     */
    public function all(): array
    {
        return $this->withChatsFirst(
            $this->offered(static fn (RecordReceiverSource $source): array => $source->receivers()),
        );
    }

    /**
     * At most so many of the newest agents whose name or chat holds the words, those without a chat last.
     *
     * @param  Option<string>  $words
     * @param  int  $maximum
     * @return list<RecordReceiver>
     */
    public function newest(int $maximum, Option $words = new None()): array
    {
        $offered = $this->offered(
            static fn (RecordReceiverSource $source): array => $source->newestReceivers($maximum, $words),
        );

        return $this->withChatsFirst(array_slice($offered, 0, $maximum));
    }

    /**
     * Those of the actors the viewer can choose.
     *
     * @param  list<string>  $actorIds
     * @return list<RecordReceiver>
     */
    public function among(array $actorIds): array
    {
        return $this->withChatsFirst(
            $this->offered(static fn (RecordReceiverSource $source): array => $source->receiversAmong($actorIds)),
        );
    }

    /**
     * The agents with their chats, those without one last.
     *
     * @param  list<RecordReceiver>  $offered
     * @return list<RecordReceiver>
     */
    private function withChatsFirst(array $offered): array
    {
        $receivers = $this->inChats($offered);

        usort(
            $receivers,
            static fn (RecordReceiver $a, RecordReceiver $b): int => $a->chat->isEmpty() <=> $b->chat->isEmpty(),
        );

        return $receivers;
    }

    /**
     * The agents the enabled domains offer.
     *
     * @param  Closure(RecordReceiverSource): list<RecordReceiver>  $read
     * @return list<RecordReceiver>
     */
    private function offered(Closure $read): array
    {
        $receivers = [];

        foreach ($this->journal->extensions()->implementing(RecordReceiverSource::class)->make() as $source) {
            array_push($receivers, ...$read($source));
        }

        return $receivers;
    }

    /**
     * The agents, each with the chat it works in when it has one.
     *
     * @param  list<RecordReceiver>  $receivers
     * @return list<RecordReceiver>
     */
    private function inChats(array $receivers): array
    {
        $groups = $this->ownerGroups->groupsOf(array_column($receivers, 'actorId'));
        $named = [];

        foreach ($receivers as $receiver) {
            $named[] = $groups[$receiver->actorId]->chatName()->map($receiver->inChat(...))->getOrElse($receiver);
        }

        return $named;
    }
}
