<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\Journal;
use App\Http\Dto\RecordReceiver;
use App\Http\Enums\OwnerGroupRank;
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
        $receivers = [];

        foreach ($this->journal->extensions()->implementing(RecordReceiverSource::class)->make() as $source) {
            array_push($receivers, ...$source->receivers());
        }

        $groups = $this->ownerGroups->groupsOf(array_column($receivers, 'actorId'));
        $known = [];

        foreach ($receivers as $receiver) {
            $group = $groups[$receiver->actorId];

            if ($group->rank === OwnerGroupRank::Chat) {
                $receiver = $receiver->inChat($group->label);
            }

            $known[] = $receiver;
        }

        usort(
            $known,
            static fn (RecordReceiver $a, RecordReceiver $b): int => $a->chat->isEmpty() <=> $b->chat->isEmpty(),
        );

        return $known;
    }
}
