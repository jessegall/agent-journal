<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Shell\Events\ProcessLineMeasured;
use Domain\Core\Agents\Commands\NoticeProcessLine\NoticeProcessLineCommand;

/**
 * Brings the line of processes to the main agents of the chats that wait in it.
 */
final readonly class NoticeProcessLine
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Raises the line for each of those agents.
     */
    public function handle(ProcessLineMeasured $measured): void
    {
        $this->commands->dispatch(new NoticeProcessLineCommand($measured->waiting, $measured->running));
    }
}
