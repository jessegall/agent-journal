<?php

declare(strict_types=1);

namespace Domain\Terminals\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Terminals\Commands\NoteTerminalNeeded\NoteTerminalNeededCommand;
use Domain\Terminals\Support\RefusedTools;

/**
 * Follows the first tool an agent without a terminal asks for that its program refuses there.
 */
final readonly class NoteRefusedTool
{
    public function __construct(private RefusedTools $refused, private CommandBus $commands) {}

    /**
     * Marks the chat, unless the journal refused the call itself.
     */
    public function handle(HookCalled $call): void
    {
        if (! $call->isToolRequest() || $call->decision->isRefusal()) {
            return;
        }

        foreach ($call->toolType as $tool) {
            foreach ($this->refused->takeFirst($call->runId, $tool) as $chatId) {
                $this->commands->dispatch(new NoteTerminalNeededCommand($chatId));
            }
        }
    }
}
