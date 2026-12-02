<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\Events\Listener;
use App\Inboxes\Models\Inbox;
use App\Processes\Events\ProcessRunWatched;
use App\Processes\Models\ProcessRun;
use Domain\Chat\Commands\CreateChatMessage\CreateChatMessageCommand;
use Domain\Chat\Commands\DockSource\DockSourceCommand;
use Domain\Chat\Enums\ChatMessageType;

/**
 * Once an agent's start_process run is watched, the run docks in the agent's own chat with its output at once, and a
 * chat mark records it there, reading the same run card; a run nobody's agent started is left out.
 */
final readonly class DockStartedProcess implements Listener
{
    public function __construct(private CommandBus $commands) {}

    public function handle(ProcessRunWatched $event): void
    {
        $run = ProcessRun::findForAnyActor($event->runId);
        $agent = $run->author();

        if (! $agent->isAgent()) {
            return;
        }

        $chat = Inbox::findPersonalOf($agent)->id;
        $this->commands->run(new DockSourceCommand($chat, ProcessRun::linkType(), $run->id));

        $this->commands->run(
            new CreateChatMessageCommand($chat, ProcessRun::linkType(), $run->id, ChatMessageType::Event),
        );
    }
}
