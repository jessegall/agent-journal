<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Jobs;

use App\Engine\Bus\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\Option;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Mentions\MentionReader;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Links each record a new message names to the message and to its inbox. The link goes from the record, as the one from an
 * inbox names what its conversation is about.
 */
final readonly class MentionLinker implements Job, ShouldQueue
{
    public function __construct(public string $inboxId, public string $messageId) {}

    /**
     * Links the records; nothing for a message that is gone.
     */
    public function handle(MentionReader $mentions, LinkReader $links, CommandBus $commands): void
    {
        $inbox = RecordReference::to(Inbox::class, $this->inboxId);
        $message = RecordReference::to(Message::class, $this->messageId);

        $records = $this->body()->map($mentions->recordsIn(...))->getOrElse([]);

        foreach ($records as $record) {
            foreach ([$message, $inbox] as $position) {
                if ($record->doesNotEqual($position) && ! $links->isLinked($record, $position)) {
                    $commands->dispatch(new CreateLinkCommand($record->toText(), $position->toText()));
                }
            }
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
