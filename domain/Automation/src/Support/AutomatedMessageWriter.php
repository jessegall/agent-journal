<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Some;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\RecordReference;
use Domain\Automation\Models\AutomationRun;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Dto\MessageCopy;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;

/**
 * Writes what an automation says in a chat, as the journal itself, and links it to the run that wrote it.
 */
final readonly class AutomatedMessageWriter
{
    public function __construct(
        private InboxesApi $inboxes,
        private CurrentActor $current,
        private CommandBus $bus,
    ) {}

    /**
     * The message of the run, which a run writes only once.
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
        $made = AutomationRun::query()->findOrFail($runId)->automation;
        $copy = MessageCopy::keyed($runId, 1, workSubjects: $made->work_subjects);
        $chat = RecordReference::to(Inbox::class, $chatId);
        $written = $this->inboxes->send($chat->toText(), $text, copy: new Some($copy));
        $message = RecordReference::to(Message::class, $written->id);
        $run = RecordReference::to(AutomationRun::class, $runId);

        $command = new CreateLinkCommand($message->toText(), $run->toText(), keepsExisting: true);

        $this->bus->dispatch($command);

        return $message;
    }
}
