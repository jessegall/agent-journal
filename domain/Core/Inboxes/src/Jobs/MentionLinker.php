<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Contracts\NamedRecordLinker;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Support\OutsiderPlaces;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Links each record a new message names to the message and to its inbox.
 */
final readonly class MentionLinker implements Job, ShouldQueue
{
    public function __construct(public string $inboxId, public string $messageId) {}

    /**
     * Links the records; nothing for a message that is gone or was written in another journal, whose words name no record
     * here.
     */
    public function handle(NamedRecordLinker $mentions, OutsiderPlaces $places): void
    {
        $inbox = RecordReference::to(Inbox::class, $this->inboxId);
        $message = RecordReference::to(Message::class, $this->messageId);

        foreach ($this->message() as $written) {
            if (! $places->isOutsider($written->actor_id)) {
                $mentions->linkNamedIn($written->body, [$message, $inbox]);
            }
        }
    }

    /**
     * The message; none for one that is gone.
     *
     * @return Option<Message>
     */
    private function message(): Option
    {
        return Message::queryUnder(Inbox::query()->whereKey($this->inboxId))->whereKey($this->messageId)->option();
    }
}
