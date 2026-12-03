<?php

declare(strict_types=1);

namespace App\States\Listeners;

use App\Access\Contracts\StackAdmission;
use App\Actors\Contracts\ActorRunner;
use App\Agents\Events\StateCommandReplied;
use App\Agents\Models\AgentStackRow;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\Events\Listener;
use App\Bus\Contracts\GuardedCommandBus;
use App\Bus\Enums\CommandEntry;
use App\Bus\RequestKey;
use App\States\Engine\Enums\CommandOriginStatus;
use App\States\Exceptions\StateReplyRefused;
use App\Support\CommandRegistry;
use App\Support\StackOperationDeadline;
use Closure;
use Psr\Log\LoggerInterface;

/**
 * Runs a command a state answered a hook or a moment of its frame's life with, once the change committed, while the
 * agent's stack is still open; a command that is refused or finds the stack closed is logged and not retried. A command
 * that runs only under a request key runs under one made from the answer itself, so a replayed answer finds its receipt.
 */
final readonly class RunStateCommand implements Listener
{
    public function __construct(
        private GuardedCommandBus $bus,
        private StackAdmission $admission,
        private StackOperationDeadline $deadline,
        private CommandRegistry $commands,
        private ActorRunner $actors,
        private LoggerInterface $log,
        private RequestKey $requestKey,
    ) {}

    public function handle(StateCommandReplied $replied): void
    {
        $command = $replied->command;

        if ($this->commands->entryOf($command::class) !== CommandEntry::Application) {
            throw StateReplyRefused::notApplicationCommand($command::class);
        }

        $status = $this->status($command, $replied, fn () => $this->admittedRun($replied, $command));

        if ($status !== CommandOriginStatus::Eligible) {
            $this->log->info('A command a state answered with was skipped.', [
                'command' => $command::class,
                'target' => $replied->target->description(),
                'outcome' => $status->value,
            ]);
        }
    }

    /**
     * The same answer of the same stack always makes the same key.
     */
    private function keyOf(StateCommandReplied $replied): string
    {
        $digest = hash('sha256', $replied->target->description().serialize($replied->command));

        return 'state-'.substr($digest, 0, 40);
    }

    /**
     * @param  Command<mixed>  $command
     * @param  Closure(): CommandOriginStatus  $run
     */
    private function status(Command $command, StateCommandReplied $replied, Closure $run): CommandOriginStatus
    {
        if (! $this->commands->requiresRequestKey($command::class)) {
            return $run();
        }

        return $this->requestKey->within($this->keyOf($replied), $run);
    }

    /**
     * @param  Command<mixed>  $command
     */
    private function admittedRun(StateCommandReplied $replied, Command $command): CommandOriginStatus
    {
        return $this->actors->within(
            $replied->actor,
            $replied->authority,
            fn () => $this->admittedGuardedRun($replied, $command),
        );
    }

    /**
     * @param  Command<mixed>  $command
     */
    private function admittedGuardedRun(StateCommandReplied $replied, Command $command): CommandOriginStatus
    {
        return $this->admission->admit(
            $replied->target->sessionId,
            $this->deadline,
            fn () => $this->guardedRun($command, $replied),
        );
    }

    /**
     * Whether the answer's target still has an active stack to run the command on.
     */
    private static function targetStatus(StateCommandReplied $replied): CommandOriginStatus
    {
        if (! AgentStackRow::findActiveFor($replied->target)->isDefined()) {
            return CommandOriginStatus::TargetUnavailable;
        }

        return CommandOriginStatus::Eligible;
    }

    /**
     * @param  Command<mixed>  $command
     */
    private function guardedRun(Command $command, StateCommandReplied $replied): CommandOriginStatus
    {
        return $this->bus->runGuarded($command, fn () => self::targetStatus($replied));
    }
}
