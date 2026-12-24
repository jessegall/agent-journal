<?php

declare(strict_types=1);

namespace Domain\Chat\Automation;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Models\AutomationRun;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Dto\MessageCopy;
use Domain\Core\Inboxes\Models\Message;

/**
 * Writes what an automation says in a chat, as the journal itself, and links it to the run that wrote it.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class AutomatedMessageWriter
{
    public function __construct(
        private InboxesApi $inboxes,
        private CurrentActor $current,
        private LinkReader $links,
        private CommandBus $bus,
    ) {}

    /**
     * The message of the run, which a run writes once however often it asks for it.
     */
    public function write(string $chatId, string $runId, string $text): RecordReference
    {
        return $this->current->actingAsJournal(fn (): RecordReference => $this->writeLinked($chatId, $runId, $text));
    }

    /**
     * Writes the message with its link, unless both stand already.
     */
    private function writeLinked(string $chatId, string $runId, string $text): RecordReference
    {
        $copy = MessageCopy::keyed($runId, 1);
        $written = $this->inboxes->send($chatId, $text, copy: new Some($copy));
        $message = RecordReference::to(Message::class, $written->id);
        $run = RecordReference::to(AutomationRun::class, $runId);

        if (! $this->links->isLinked($message, $run)) {
            $this->bus->dispatch(new CreateLinkCommand($message->toText(), $run->toText()));
        }

        return $message;
    }
}
