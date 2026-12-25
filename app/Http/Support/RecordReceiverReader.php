<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\Journal;
use App\Http\Dto\RecordReceiver;
use App\Http\Pages\Contracts\RecordReceiverSource;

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
        $receivers = $this->inChats($this->offered());

        usort(
            $receivers,
            static fn (RecordReceiver $a, RecordReceiver $b): int => $a->chat->isEmpty() <=> $b->chat->isEmpty(),
        );

        return $receivers;
    }

    /**
     * The agents the enabled domains offer.
     *
     * @return list<RecordReceiver>
     */
    private function offered(): array
    {
        $receivers = [];

        foreach ($this->journal->extensions()->implementing(RecordReceiverSource::class)->make() as $source) {
            array_push($receivers, ...$source->receivers());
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
