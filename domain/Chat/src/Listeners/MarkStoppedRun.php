<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use Domain\Chat\ChatSubject;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use PhpOption\None;

/**
 * Marks a chat's agent as stopped as soon as someone asks its run to stop.
 */
final readonly class MarkStoppedRun
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Creates the stopped mark in the chat the run works for; a run for anything else gets none.
     */
    public function handle(DriverRunStopRequested $stop): void
    {
        foreach (ChatSubject::chatIdOf($stop->subject) as $inboxId) {
            $data = CreateChatMarkData::from(['type' => ChatMarkType::Stopped]);
            $this->commands->dispatch(new CreateChatMarkCommand($stop->actorId, $inboxId, $data, None::create()));
        }
    }
}
