<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Commands\ReportStoppedWork\ReportStoppedWorkCommand;
use Domain\Core\Agents\Messages\AssignmentReader;
use Domain\Terminals\Models\TerminalChat;

/**
 * Ends the run of a chat in a terminal, and notifies the parent of a subagent why it could not go on.
 */
final readonly class TerminalRunEnder
{
    public function __construct(
        private CommandBus $commands,
        private AssignmentReader $assignments,
    ) {}

    /**
     * Ends the run of the token, with a reason when it had to stop; false for a token of no run.
     */
    public function end(string $token, string $failure): bool
    {
        foreach (DriverRun::query()->issuedToken($token)->option() as $run) {
            $this->tellParent($run, $failure);

            $this->endIfOpen($run);

            return true;
        }

        return false;
    }

    /**
     * Writes to the parent of a subagent why it could not go on, once for a run and also when its session ended the run
     * first; nothing for one that ended well, or a chat of a user.
     */
    private function tellParent(DriverRun $run, string $failure): void
    {
        if (Option::fromValue($failure)->isEmpty()) {
            return;
        }

        foreach (TerminalChat::query()->forRun($run->id)->option() as $chat) {
            foreach ($this->assignments->activeWorkOf($chat->inbox_id, $chat->agent_actor_id) as $work) {
                $this->commands->dispatch(new ReportStoppedWorkCommand(
                    $work->id,
                    $run->id,
                    __('terminals.subagent.stopped', ['reason' => $failure]),
                    $run->isTurnOpen(),
                ));
            }
        }
    }

    /**
     * Ends the run unless it ended already.
     */
    private function endIfOpen(DriverRun $run): void
    {
        if ($run->is_ended) {
            return;
        }

        $this->commands->dispatch(new EndDriverRunCommand($run->id));
    }
}
