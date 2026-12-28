<?php

declare(strict_types=1);

namespace Domain\Delegation\Support;

use App\Engine\Bus\CommandBuilder;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Exceptions\RecordMissing;
use App\Mcp\ToolCommandInput;
use Domain\Delegation\Commands\DispatchAgent\DispatchAgentCommand;
use Domain\Delegation\Dto\BulkStartOutcome;
use Domain\Delegation\Dto\RefusedJob;
use Domain\Delegation\Dto\StartedJob;
use Domain\Delegation\Exceptions\DelegationRefused;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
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

    public function __construct(private CommandBus $commands, private RecordTypeRegistry $types) {}

    /**
     * Starts an agent for each job in their order; refused when there are none, or more than one call may start.
     *
     * @param  list<array<string, mixed>>  $jobs  the arguments of each, as agents_dispatch takes them
     * @param  array<string, mixed>  $shared  the arguments of every job that does not give its own
     * @return BulkStartOutcome
     */
    public function startAll(array $jobs, array $shared): BulkStartOutcome
    {
        if ($jobs === [] || count($jobs) > self::JOBS_LIMIT) {
            throw DelegationRefused::jobsCount(count($jobs), self::JOBS_LIMIT);
        }

        $outcomes = [];

        foreach ($jobs as $index => $job) {
            $outcomes[] = $this->attempt($index + 1, [...$shared, ...$job]);
        }

        return BulkStartOutcome::of($outcomes);
    }

    /**
     * Starts the agent of one job, or gives why it did not start.
     *
     * @param  int  $place
     * @param  array<string, mixed>  $arguments
     * @return StartedJob|RefusedJob
     */
    private function attempt(int $place, array $arguments): StartedJob|RefusedJob
    {
        $role = is_string($arguments['role'] ?? null) ? trim($arguments['role']) : __('delegation.bulk.without_role');

        try {
            $input = new ToolCommandInput(new Request($arguments), $this->types);
            $receipt = $this->commands->dispatch(new CommandBuilder()->build(DispatchAgentCommand::class, $input));
        } catch (DomainRefusal $refusal) {
            return new RefusedJob($place, $role, $refusal->messageForAgent());
        } catch (ModelNotFoundException $failure) {
            return new RefusedJob($place, $role, RecordMissing::of($failure->getModel())->messageForAgent());
        } catch (ValidationException $failure) {
            return new RefusedJob($place, $role, ValidationMessages::from($failure));
        }

        return new StartedJob($role, $receipt->agentId, $receipt->name, $receipt->inboxId);
    }
}
