<?php

declare(strict_types=1);

namespace Domain\Terminals\Jobs;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Contracts\Job;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;

/**
 * Writes what was said in a terminal chat's program in its inbox, as the one who said it, and records the others who
 * heard it as readers so none of them starts a turn on it.
 */
final readonly class WriteTerminalMessage implements Job
{
    /**
     * @param  string  $writerId
     * @param  string  $inboxId
     * @param  string  $body
     * @param  list<string>  $readerIds  the actors that already have the message, as they heard it in the program
     */
    public function __construct(
        public string $writerId,
        public string $inboxId,
        public string $body,
        public array $readerIds,
    ) {}

    /**
     * Writes the message as the writer, then has each reader read it.
     */
    public function handle(CurrentActor $current, InboxesApi $inboxes): void
    {
        $data = CreateMessageData::from(['body' => $this->body]);

        $message = $current->actingAs($this->writerId, fn () => $inboxes->createMessage($this->inboxId, $data));

        foreach ($this->readerIds as $readerId) {
            $current->actingAs($readerId, fn () => $inboxes->readMessages($this->inboxId, [$message->id]));
        }
    }
}
