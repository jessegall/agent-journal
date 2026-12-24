<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use Closure;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\JournalLinks\Data\Contract\ChangeData;
use Domain\JournalLinks\Dto\IncomingMark;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Models\LinkedMessage;

/**
 * Does here what a member of the other journal did with a message there: react to it, or read it. What is about a message
 * that is gone here, or by somebody who takes no part, is left out.
 */
final readonly class IncomingMarks
{
    public function __construct(private CurrentActor $current, private InboxesApi $inboxes) {}

    /**
     * Gives the message their reaction.
     */
    public function addReaction(JournalLink $link, ChangeData $change): void
    {
        $this->asMember($link, $change, function (MessageContract $message, IncomingMark $mark): void {
            foreach ($mark->reaction as $reaction) {
                $this->inboxes->addReaction($message->inboxId, $message->id, $reaction);
            }
        });
    }

    /**
     * Takes their reaction back.
     */
    public function removeReaction(JournalLink $link, ChangeData $change): void
    {
        $this->asMember($link, $change, function (MessageContract $message, IncomingMark $mark): void {
            foreach ($mark->reaction as $reaction) {
                $this->inboxes->removeReaction($message->inboxId, $message->id, $reaction);
            }
        });
    }

    /**
     * Marks the message as read by them, unless its words changed after they read it.
     */
    public function read(JournalLink $link, ChangeData $change): void
    {
        $this->asMember($link, $change, function (MessageContract $message, IncomingMark $mark): void {
            $this->inboxes->read($message->inboxId, [$message->id => $mark->revision]);
        });
    }

    /**
     * Runs the work as the member the change names, on the message it names.
     *
     * @param  JournalLink  $link
     * @param  ChangeData  $change
     * @param  Closure(MessageContract, IncomingMark): void  $work
     */
    private function asMember(JournalLink $link, ChangeData $change, Closure $work): void
    {
        foreach (IncomingMark::of($change) as $mark) {
            $message = $link->linkedMessages()->withSharedId($mark->sharedId)->option()->flatMap(
                fn (LinkedMessage $linked) => $this->inboxes->findMessageById($linked->message_id),
            );

            foreach ($link->members()->where('remote_id', $mark->memberId)->option() as $member) {
                foreach ($message as $found) {
                    $this->current->actingAs($member->actor_id, static fn () => $work($found, $mark));
                }
            }
        }
    }
}
