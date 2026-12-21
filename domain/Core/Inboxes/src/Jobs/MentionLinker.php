<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Contracts\NamedRecordLinker;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Links each record a new message names to the message and to its inbox.
 */
final readonly class MentionLinker implements Job, ShouldQueue
{
    public function __construct(public string $inboxId, public string $messageId) {}

    /**
     * Links the records; nothing for a message that is gone.
     */
    public function handle(NamedRecordLinker $mentions): void
    {
        $inbox = RecordReference::to(Inbox::class, $this->inboxId);
        $message = RecordReference::to(Message::class, $this->messageId);

        foreach ($this->body() as $body) {
            $mentions->linkNamedIn($body, [$message, $inbox]);
        }
    }

    /**
     * The words of the message; none for one that is gone.
     *
     * @return Option<string>
     */
    private function body(): Option
    {
        return Inbox::query()->whereKey($this->inboxId)->option()
            ->flatMap(fn (Inbox $inbox): Option => Option::fromValue($inbox->getMessages([$this->messageId])->first()))
            ->map(static fn (Message $message): string => $message->body);
    }
}
