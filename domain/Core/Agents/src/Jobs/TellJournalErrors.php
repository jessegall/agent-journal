<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Agents\Commands\StartWithNotice\StartWithNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\States\JournalErrorsState;
use Domain\Core\Agents\Support\JournalErrorTelling;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Tells an agent how many new errors the journal recorded, and starts a turn of it when it runs none.
 */
final readonly class TellJournalErrors implements BusMessage, ShouldQueue
{
    public function __construct(public string $actorId, public int $count) {}

    /**
     * Holds the one line for the agent.
     */
    public function handle(CommandBus $commands, JournalErrorTelling $telling): void
    {
        $text = trans_choice('agents.prompts.journal_errors', $this->count);
        $data = HoldAgentNoticeData::new(JournalErrorsState::SOURCE, $text);

        $telling->during(fn (): mixed => $commands->dispatch(new StartWithNoticeCommand($this->actorId, $data)));
    }
}
