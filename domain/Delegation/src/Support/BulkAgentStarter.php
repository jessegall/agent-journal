<?php

declare(strict_types=1);

namespace Domain\Delegation\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Records\Exceptions\RecordMissing;
use Closure;
use Domain\Delegation\Commands\DispatchAgent\DispatchAgentCommand;
use Domain\Delegation\Dto\BulkStartOutcome;
use Domain\Delegation\Dto\RefusedJob;
use Domain\Delegation\Dto\StartedJob;
use Domain\Delegation\Exceptions\DelegationRefused;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Support\ValidationMessages;

/**
 * Starts a child agent for each of several jobs. Each is a command of its own, so one that is refused stops none of the
 * others.
 */
final readonly class BulkAgentStarter
{
    /**
     * The most agents one call starts.
     */
    public const int JOBS_LIMIT = 20;

    public function __construct(private CommandBus $commands) {}

    /**
     * Starts an agent for each job in their order; refused when there are none, or more than one call may start.
     *
     * @param  list<array<string, mixed>>  $jobs  the arguments of each, as agents_dispatch takes them
     * @param  array<string, mixed>  $shared  the arguments of every job that does not give its own
     * @param  Closure(array<string, mixed>): DispatchAgentCommand  $commandOf
     * @return BulkStartOutcome
     */
    public function startAll(array $jobs, array $shared, Closure $commandOf): BulkStartOutcome
    {
        if ($jobs === [] || count($jobs) > self::JOBS_LIMIT) {
            throw DelegationRefused::jobsCount(count($jobs), self::JOBS_LIMIT);
        }

        $outcomes = [];

        foreach ($jobs as $index => $job) {
            $arguments = [...$shared, ...$job];

            $outcomes[] = $this->attempt($index + 1, $arguments, $commandOf);
        }

        return BulkStartOutcome::of($outcomes);
    }

    /**
     * The command of each job that can be built; one that cannot is refused when it is started.
     *
     * @param  list<array<string, mixed>>  $jobs  the arguments of each, with the shared ones
     * @param  Closure(array<string, mixed>): DispatchAgentCommand  $commandOf
     * @return list<DispatchAgentCommand>
     */
    public function commandsOf(array $jobs, Closure $commandOf): array
    {
        $commands = [];

        foreach (array_slice($jobs, 0, self::JOBS_LIMIT) as $index => $job) {
            $outcome = $this->built($index + 1, $job, $commandOf);

            if ($outcome instanceof DispatchAgentCommand) {
                $commands[] = $outcome;
            }
        }

        return $commands;
    }

    /**
     * Starts the agent of one job, or gives why it did not start.
     *
     * @param  int  $place
     * @param  array<string, mixed>  $arguments
     * @param  Closure(array<string, mixed>): DispatchAgentCommand  $commandOf
     * @return StartedJob|RefusedJob
     */
    private function attempt(int $place, array $arguments, Closure $commandOf): StartedJob|RefusedJob
    {
        $command = $this->built($place, $arguments, $commandOf);

        if ($command instanceof RefusedJob) {
            return $command;
        }

        try {
            $receipt = $this->commands->dispatch($command);
        } catch (DomainRefusal|ModelNotFoundException|ValidationException $failure) {
            return self::refused($place, $arguments, $failure);
        }

        return new StartedJob(self::roleOf($arguments), $receipt->agentId, $receipt->name, $receipt->inboxId);
    }

    /**
     * The command of one job, or why it cannot be built.
     *
     * @param  int  $place
     * @param  array<string, mixed>  $arguments
     * @param  Closure(array<string, mixed>): DispatchAgentCommand  $commandOf
     * @return DispatchAgentCommand|RefusedJob
     */
    private function built(int $place, array $arguments, Closure $commandOf): DispatchAgentCommand|RefusedJob
    {
        try {
            return $commandOf($arguments);
        } catch (DomainRefusal|ModelNotFoundException|ValidationException $failure) {
            return self::refused($place, $arguments, $failure);
        }
    }

    /**
     * The job with why it did not start.
     *
     * @param  int  $place
     * @param  array<string, mixed>  $arguments
     * @param  DomainRefusal|ModelNotFoundException<Model>|ValidationException  $failure
     * @return RefusedJob
     */
    private static function refused(
        int $place,
        array $arguments,
        DomainRefusal|ModelNotFoundException|ValidationException $failure,
    ): RefusedJob {
        $reason = match (true) {
            $failure instanceof DomainRefusal => $failure->messageForAgent(),
            $failure instanceof ModelNotFoundException => RecordMissing::of($failure->getModel())->messageForAgent(),
            default => ValidationMessages::from($failure),
        };

        return new RefusedJob($place, self::roleOf($arguments), $reason);
    }

    /**
     * What the job calls its agent.
     *
     * @param  array<string, mixed>  $arguments
     * @return string
     */
    private static function roleOf(array $arguments): string
    {
        if (is_string($arguments['role'] ?? null)) {
            return trim($arguments['role']);
        }

        return __('delegation.bulk.without_role');
    }
}
