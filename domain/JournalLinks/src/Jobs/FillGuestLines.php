<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\RecoverableJob;
use App\Engine\Domains\ChronologicalPosition;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Domain\JournalLinks\Commands\KeepGuestLine\KeepGuestLineCommand;
use Illuminate\Support\Collection;

/**
 * Writes the lines of the messages written before a guest who reads earlier ones joined.
 */
final readonly class FillGuestLines implements RecoverableJob
{
    /**
     * How many messages a person typed one page holds.
     */
    private const int PAGE_SIZE = 50;

    public function __construct(public string $inboxId) {}

    /**
     * Writes the lines of what people typed and of the answers to it, newest page first.
     */
    public function handle(CommandBus $commands, InboxesApi $inboxes): void
    {
        $filters = MessageFilters::inInbox($this->inboxId)->fromPage()->last(self::PAGE_SIZE);
        $page = new Collection($inboxes->findMessages($filters));

        while ($page->isNotEmpty()) {
            $ids = $page->map(static fn (MessageContract $message): string => $message->id)->values()->all();
            $answers = $inboxes->findMessages(MessageFilters::inInbox($this->inboxId)->answeringAny($ids));

            foreach ([...$ids, ...array_keys(new Collection($answers)->all())] as $messageId) {
                $commands->dispatch(new KeepGuestLineCommand($messageId, $this->inboxId));
            }

            $oldest = $page->first();
            $olderFilters = $filters->before(ChronologicalPosition::at($oldest->createdAt, $oldest->id));
            $page = new Collection($inboxes->findMessages($olderFilters));
        }
    }
}
