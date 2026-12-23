<?php

declare(strict_types=1);

namespace Domain\Automation\Jobs;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\CauseChain;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Bus\Exceptions\DomainRefusal;
use Domain\Automation\Commands\FailAutomationRun\FailAutomationRunCommand;
use Domain\Automation\Commands\PerformAutomationRun\PerformAutomationRunCommand;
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

    public function __construct(public readonly string $runId) {}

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
            $command = new PerformAutomationRunCommand($run->automation_id, $run->id);
            $work = static fn (): AutomationRunResource => $commands->dispatch($command);

            try {
                $causes->during(
                    $run->chainOfWork(),
                    static fn (): AutomationRunResource => $current->actingAs($run->automation->actor_id, $work),
                );
            } catch (DomainRefusal $refusal) {
                self::fail($run, $refusal->getMessage(), $commands);
            } catch (Throwable $failure) {
                if ($this->connection !== 'sync') {
                    throw $failure;
                }

                report($failure);
                self::fail($run, __('automation.run.failed'), $commands);
            }
        }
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
        $commands->dispatch(new FailAutomationRunCommand($run->automation_id, $run->id, $reason));
    }
}
