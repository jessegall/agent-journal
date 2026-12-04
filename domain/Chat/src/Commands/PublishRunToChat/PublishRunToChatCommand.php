<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\PublishRunToChat;

use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Command;

/**
 * A watched run an agent started docks in each chat the agent takes part in, with a chat mark that reads its card;
 * only the watch of the run leads to it.
 *
 * The run and its author's chats are read without locks before docking the run.
 *
 * @extends Command<null>
 */
#[ReadsOneSnapshot]
final readonly class PublishRunToChatCommand extends Command
{
    public function __construct(public string $runId) {}
}
