<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\DisplayOnly;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\InboxesApi;
use PhpOption\Some;

/**
 * Marks a chat's agent as stopped as soon as someone asks its run to stop.
 */
final readonly class MarkStoppedRun implements DisplayOnly
{
    public function __construct(
        private CurrentActor $current,
        private CommandBus $commands,
        private InboxesApi $inboxes,
    ) {}

    /**
     * Creates the one stopped mark of the run in the chat it works for; a second stop of the run, and a run for anything
     * else, gets none.
     */
    public function handle(DriverRunStopRequested $stop): void
    {
        $occurrence = "stop/{$stop->runId}";
        $isMarked = static fn (string $inboxId): bool => ChatMark::query()->inInbox($inboxId)->ofToolCall($occurrence)->exists();
        $unmarkedChat = InboxSubject::inboxIdOf($stop->subject)->filter($this->inboxes->exists(...))->filterNot($isMarked);

        foreach ($unmarkedChat as $inboxId) {
            $data = CreateChatMarkData::from(['type' => ChatMarkType::Stopped]);
            $command = new CreateChatMarkCommand($inboxId, $data, new Some($occurrence));

            // A user stops the run, and the mark stands among what the stopped agent did.
            $this->current->actingAs($stop->actorId, fn (): mixed => $this->commands->dispatch($command));
        }
    }
}
