<?php

declare(strict_types=1);

namespace Domain\Chat\Jobs;

use App\Bus\JournalCommandDispatcher;
use Domain\Chat\Commands\FinishChatRemoval\FinishChatRemovalCommand;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Finishes a chat's removal after it commits; it fails and runs again while one of the chat's agents still runs.
 */
final class FinishChatRemoval implements ShouldQueueAfterCommit
{
    use Queueable;

    /**
     * @param  list<string>  $inboxIds
     * @param  list<string>  $agentIds
     */
    public function __construct(public readonly array $inboxIds, public readonly array $agentIds) {}

    public function handle(JournalCommandDispatcher $commands): void
    {
        $commands->run(new FinishChatRemovalCommand($this->inboxIds, $this->agentIds));
    }
}
