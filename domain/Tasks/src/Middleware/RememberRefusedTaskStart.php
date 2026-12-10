<?php

declare(strict_types=1);

namespace Domain\Tasks\Middleware;

use App\Actors\Enums\ActorAbility;
use App\Bus\CommandCall;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\CommandMiddleware;
use Closure;
use Domain\Tasks\Commands\RecordTaskStartWait\RecordTaskStartWaitCommand;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Exceptions\TaskDependenciesUnmet;

/**
 * Around a task start, outside its transaction: when an agent's start is refused on unfinished prerequisites, the wait
 * to start it is kept by a command of its own once the refused one rolled back, and the refusal still reaches the
 * agent. A user's refused start keeps nothing.
 *
 * @deprecated
 */
final readonly class RememberRefusedTaskStart implements CommandMiddleware
{
    public function __construct(private CommandBus $commands) {}

    public function handle(CommandCall $call, Closure $next): mixed
    {
        try {
            return $next($call);
        } catch (TaskDependenciesUnmet $refused) {
            $command = $call->command();

            if ($this->shouldRememberStartRefusal($command, $call)) {
                $this->commands->run(new RecordTaskStartWaitCommand($command->taskId));
            }

            throw $refused;
        }
    }

    /**
     * @param  \App\Bus\Contracts\Command<*>  $command
     *
     * @phpstan-assert-if-true =\Domain\Tasks\Commands\StartTask\StartTaskCommand $command
     */
    private function shouldRememberStartRefusal(Command $command, CommandCall $call): bool
    {
        return $command instanceof StartTaskCommand && ActorAbility::WorksInSessions->isHeldBy($call->actor());
    }
}
