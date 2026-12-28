<?php

declare(strict_types=1);

namespace Domain\Automation\Jobs;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use Domain\Automation\Commands\BeginCheck\BeginCheckCommand;
use Domain\Automation\Commands\CheckAutomationReach\CheckAutomationReachCommand;
use Domain\Automation\Commands\FinishCheck\FinishCheckCommand;
use Domain\Automation\Data\CheckResultData;
use Domain\Automation\Dto\BoundedCheck;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\CheckStatus;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\CheckRunnerRegistry;
use Domain\Automation\Support\WorkAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\FailOnTimeout;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;

/**
 * Runs one reserved check outside the automation transaction. One the worker stops ends with its reason, and is not given
 * to the worker again hours later.
 */
#[FailOnTimeout]
final class PerformCheck implements Job, ShouldBeUnique, ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Its first run builds an image, which takes minutes on a small server, so it never holds the short jobs.
     */
    public string $connection = 'long';

    /**
     * A check that waits for another run of itself goes back in the line.
     */
    public int $tries = 3;

    /**
     * Shorter than its locks last, so they never open while it runs.
     */
    public int $timeout = BoundedCheck::JOB_SECONDS_LIMIT;

    public int $uniqueFor = BoundedCheck::RESERVATION_SECONDS_LIMIT;

    public function __construct(
        public readonly string $automationId,
        public readonly string $attempt,
        public readonly int $version,
        public readonly bool $manual = false,
    ) {}

    /**
     * Each reserved attempt has one queue entry.
     */
    public function uniqueId(): string
    {
        return $this->attempt;
    }

    /**
     * @return list<WithoutOverlapping>
     */
    public function middleware(): array
    {
        $lock = new WithoutOverlapping($this->automationId);

        return [$lock->releaseAfter(15)->expireAfter(BoundedCheck::LOCK_SECONDS_LIMIT)];
    }

    /**
     * Finishes only the reserved attempt against the approved definition.
     */
    public function handle(
        CommandBus $commands,
        ActorResolver $actors,
        WorkAccess $access,
        CheckRunnerRegistry $runners,
    ): void {
        if ($this->isGone()) {
            return;
        }

        $commands->dispatch(new BeginCheckCommand($this->automationId, $this->attempt));

        foreach (Automation::findById($this->automationId) as $automation) {
            if ($automation->check_attempt->select($this->attempt)->isEmpty()) {
                return;
            }

            $result = CheckResultData::from(['status' => CheckStatus::Waiting]);

            if ($this->isWanted($automation)) {
                if ($access->allows($automation)) {
                    $result = $this->run($automation, $actors, $runners);
                } else {
                    $commands->dispatch(new CheckAutomationReachCommand($this->automationId));
                }
            }

            $finish = new FinishCheckCommand(
                $this->automationId,
                $this->attempt,
                $this->version,
                $result,
                $this->manual,
            );

            // It may have been deleted while its command ran.
            if (! $this->isGone()) {
                $commands->dispatch($finish);
            }
        }
    }

    /**
     * Whether the check may still run: on the automation as it was when it was reserved, and not once that was switched off,
     * unless a user asks for it now.
     */
    private function isWanted(Automation $automation): bool
    {
        return ($this->manual || $automation->status->is(AutomationStatus::On))
            && $automation->edited_version === $this->version
            && $automation->decision->permitsWork();
    }

    /**
     * Whether the automation was deleted since its check was started, which can change at any moment.
     *
     * @phpstan-impure
     *
     * @return bool
     */
    private function isGone(): bool
    {
        return Automation::findById($this->automationId)->isEmpty();
    }

    /**
     * Ends the attempt when the job failed for good, so the check never seems to run on.
     */
    public function failed(): void
    {
        if ($this->isGone()) {
            return;
        }

        $result = CheckResultData::from([
            'status' => CheckStatus::CouldNotRun,
            'reason' => __('automation.check.reason.cannot_start'),
        ]);

        app(CommandBus::class)->dispatch(new FinishCheckCommand(
            $this->automationId,
            $this->attempt,
            $this->version,
            $result,
            $this->manual,
        ));
    }

    /**
     * Runs the command if its maker still has access to the folder.
     */
    private function run(Automation $automation, ActorResolver $actors, CheckRunnerRegistry $runners): CheckResultData
    {
        $actor = $actors->actorOf($automation->actor_id);
        $trigger = $automation->trigger;

        try {
            return $runners->run($actor, $trigger->check()->get());
        } catch (AuthorizationException) {
            return CheckResultData::from(['status' => CheckStatus::Waiting]);
        }
    }
}
