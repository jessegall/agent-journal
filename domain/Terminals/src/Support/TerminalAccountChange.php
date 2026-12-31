<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Dto\BesideTask;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Resources\ProcessResource;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Terminals\Commands\AllowTerminalRestart\AllowTerminalRestartCommand;
use Domain\Terminals\Commands\RecordAccountChangeWait\RecordAccountChangeWaitCommand;
use Domain\Terminals\Commands\ReportCutOffTurn\ReportCutOffTurnCommand;
use Domain\Terminals\Data\AllowTerminalRestartData;
use Domain\Terminals\Enums\AccountChangeWait;
use Domain\Terminals\Enums\WaiterHeader;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Http\Request;

/**
 * Has a terminal start its program again on the account chosen for its agent, once nothing would be lost with it.
 */
final readonly class TerminalAccountChange
{
    /**
     * What a waiter sends while something is typed in its terminal.
     */
    private const string TYPING = 'typing';

    public function __construct(
        private ProcessReader $processes,
        private CommandBus $commands,
        private AgentsApi $agents,
        private DriverRunStore $runs,
    ) {}

    /**
     * The chat and the code its terminal starts again with; none while no account is chosen or the terminal has to wait,
     * which is recorded for the menu.
     *
     * @param  DriverRunContract  $run
     * @param  Request  $request
     * @return Option<string>
     */
    public function takeFor(DriverRunContract $run, Request $request): Option
    {
        foreach (TerminalChat::query()->forRun($run->id)->changingAccount()->option() as $chat) {
            $wait = $this->waitOf($chat, WaiterHeader::Restarts->in($request));

            if ($wait->isEmpty()) {
                return new Some($this->codeFor($chat));
            }

            if (! $wait->isSameAs($chat->account_change_wait)) {
                $this->commands->dispatch(new RecordAccountChangeWaitCommand($chat->id, $wait));
            }
        }

        return new None();
    }

    /**
     * Puts the agent of the run back on the account it had, as its program did not start on the chosen one, and gives the
     * chat and the code its terminal starts again with; none for a run that ended well or whose agent changed nothing.
     *
     * @param  string  $token
     * @param  string  $failure
     * @return Option<string>
     */
    public function undoFor(string $token, string $failure): Option
    {
        if (Option::fromValue($failure)->isEmpty()) {
            return new None();
        }

        foreach ($this->runs->findFirst(DriverRunFilters::byToken($token)) as $run) {
            foreach ($this->agents->findFirst(AgentFilters::forActors($run->actorId)) as $agent) {
                if ($agent->previousChoice->isEmpty()) {
                    return new None();
                }

                $this->agents->returnToAccount($agent->id);

                return TerminalChat::query()->forRun($run->id)->option()->map($this->codeAfterReturn(...));
            }
        }

        return new None();
    }

    /**
     * Whether the agent of the run has an account to go back to.
     */
    public function canUndoFor(DriverRunContract $run): bool
    {
        return $this->agents->findFirst(AgentFilters::forActors($run->actorId))
            ->flatMap(static fn (AgentContract $agent): Option => $agent->previousChoice)
            ->isDefined();
    }

    /**
     * The code to go back with; an agent whose turn was cut off is told to go on once its terminal runs again.
     */
    private function codeAfterReturn(TerminalChat $chat): string
    {
        if ($chat->driverRun->turn()->lastId()->isDefined()) {
            $this->commands->dispatch(new ReportCutOffTurnCommand($chat->id));
        }

        return $this->codeFor($chat);
    }

    /**
     * The chat and a new code for its terminal, which works once and in the place of an earlier one.
     */
    private function codeFor(TerminalChat $chat): string
    {
        $code = TerminalSecret::issue();
        $data = AllowTerminalRestartData::new(TerminalSecret::digestOf($code));

        $this->commands->dispatch(new AllowTerminalRestartCommand($chat->id, $data));

        return "{$chat->id}:{$code}";
    }

    /**
     * What the terminal of the chat waits for; none when its program may end now.
     *
     * @param  TerminalChat  $chat
     * @param  Option<string>  $answer  what the waiter says of starting again; none for a terminal that cannot
     * @return Option<AccountChangeWait>
     */
    private function waitOf(TerminalChat $chat, Option $answer = new None()): Option
    {
        $wait = match (true) {
            $answer->isEmpty() => AccountChangeWait::Reopening,
            $chat->open_question->isDefined() => AccountChangeWait::Question,
            $this->isInTurn($chat) => AccountChangeWait::Turn,
            $this->hasWorkToLose($chat) => AccountChangeWait::Process,
            $answer->select(self::TYPING)->isDefined() => AccountChangeWait::Typing,
            default => null,
        };

        return Option::fromValue($wait);
    }

    /**
     * Whether a turn of the agent runs, or a native agent works in its program.
     */
    private function isInTurn(TerminalChat $chat): bool
    {
        $run = $chat->driverRun;

        return $run->turn()->isOpen() || $run->hasNativeAtWork();
    }

    /**
     * Whether something runs that ends by itself and would end with the program. One that only watches or stays on is
     * started again by the agent.
     */
    private function hasWorkToLose(TerminalChat $chat): bool
    {
        $hasTask = array_any(
            $chat->driverRun->turn()->tasksAtWork(),
            static fn (BesideTask $task): bool => ! $task->isMonitor,
        );

        return $hasTask || array_any(
            $this->processes->runningInBackgroundOf($chat->agent_actor_id),
            static fn (ProcessResource $process): bool => $process->type->mayWriteFiles(),
        );
    }
}
