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
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\InboxesApi;
use PhpOption\None;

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
     * Creates the stopped mark in the chat the run works for; a run for anything else gets none.
     */
    public function handle(DriverRunStopRequested $stop): void
    {
        foreach (InboxSubject::inboxIdOf($stop->subject)->filter($this->inboxes->exists(...)) as $inboxId) {
            $data = CreateChatMarkData::from(['type' => ChatMarkType::Stopped]);
            $command = new CreateChatMarkCommand($inboxId, $data, None::create());

            // A user stops the run, and the mark stands among what the stopped agent did.
            $this->current->actingAs($stop->actorId, fn (): mixed => $this->commands->dispatch($command));
        }
    }
}
