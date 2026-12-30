<?php

declare(strict_types=1);

namespace Domain\Automation\Jobs;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\CauseChain;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Automation\Commands\FailAutomationRun\FailAutomationRunCommand;
use Domain\Automation\Commands\PerformAutomationRun\PerformAutomationRunCommand;
use Domain\Automation\Dto\RunContinuation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Resources\AutomationRunResource;
use Illuminate\Container\Container;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Does the work of a run as the actor who made its automation, as a part of the chain that led to it. A worker that
 * tries again after the work was done finds the receipt and does nothing.
 */
final class PerformAutomationRun implements Job, ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /**
     * How often the queue tries the work before it gives up.
     */
    public int $tries = 3;

    /**
     * How long, in seconds, the job of a killed worker holds back the next one.
     */
    public int $uniqueFor = 600;

    /**
     * The live turn and attempt when a state resumes the run, none or one.
     *
     * @var list<RunContinuation>
     */
    private array $continuations = [];

    /**
     * @param  string  $runId
     * @param  Option<string>  $caller
     */
    public function __construct(
        public readonly string $runId,
        public readonly Option $caller = new None(),
    ) {}

    /**
     * Continues the same attempt synchronously in the turn that requested it.
     */
    public static function inTurn(string $runId, RunOrigin $origin, int $version): self
    {
        $job = new self($runId);

        $job->continuations = [new RunContinuation($origin, $version)];

        return $job->onConnection('sync');
    }

    /**
     * The work of one run is queued once at a time.
     */
    public function uniqueId(): string
    {
        return $this->runId;
    }

    /**
     * Does the work; one that is refused fails the run with the reason, and nothing happens for a run that is gone.
     */
    public function handle(CommandBus $commands, CurrentActor $current, CauseChain $causes): void
    {
        foreach (AutomationRun::findById($this->runId) as $run) {
            $continued = Option::fromValue(array_first($this->continuations));
            $origin = $continued->map(static fn (RunContinuation $found): RunOrigin => $found->origin);
            $version = $continued->map(static fn (RunContinuation $found): int => $found->version);
            $command = PerformAutomationRunCommand::forRun($run, $this->caller, $origin, $version);
            $actorId = $run->automation->actor_id;

            try {
                $causes->during(
                    $run->chainOfWork(),
                    static fn (): AutomationRunResource => self::perform($command, $actorId, $current, $commands),
                );
            } catch (DomainRefusal $refusal) {
                self::fail($run, $refusal->getMessage(), $commands);
            } catch (Throwable $failure) {
                $this->endInTurn($run, $failure, $commands);
            }
        }
    }

    /**
     * Does the work of the run as the actor of its automation.
     */
    private static function perform(
        PerformAutomationRunCommand $command,
        string $actorId,
        CurrentActor $current,
        CommandBus $commands,
    ): AutomationRunResource {
        return $current->actingAs($actorId, static fn (): AutomationRunResource => $commands->dispatch($command));
    }

    /**
     * Fails a run that broke in the turn that requested it; one of the queue is left to the queue, which tries it again.
     */
    private function endInTurn(AutomationRun $run, Throwable $failure, CommandBus $commands): void
    {
        if ($this->connection !== 'sync') {
            throw $failure;
        }

        report($failure);

        self::fail($run, __('automation.run.failed'), $commands);
    }

    /**
     * Fails the run the queue gave up on.
     */
    public function failed(): void
    {
        $commands = Container::getInstance()->make(CommandBus::class);
        $reason = __('automation.run.failed');

        foreach (AutomationRun::findById($this->runId) as $run) {
            self::fail($run, $reason, $commands);
        }
    }

    /**
     * Ends the run as failed for the reason.
     */
    private static function fail(AutomationRun $run, string $reason, CommandBus $commands): void
    {
        $version = new Some($run->version);

        $commands->dispatch(new FailAutomationRunCommand($run->id, $reason, $version));
    }
}
