<?php

declare(strict_types=1);

namespace Domain\Automation\Jobs;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Automation\Commands\BeginCheck\BeginCheckCommand;
use Domain\Automation\Commands\CheckAutomationReach\CheckAutomationReachCommand;
use Domain\Automation\Commands\DeleteAutomation\DeleteAutomationCommand;
use Domain\Automation\Commands\FinishCheck\FinishCheckCommand;
use Domain\Automation\Contracts\OpensOnPass;
use Domain\Automation\Data\CheckResultData;
use Domain\Automation\Dto\BoundedCheck;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\CheckStatus;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\ActionRegistry;
use Domain\Automation\Support\CheckRunnerRegistry;
use Domain\Automation\Support\WorkAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\FailOnTimeout;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Runs one reserved check outside the automation transaction. One the worker stops ends with its reason, and is not given
 * to the worker again hours later.
 */
#[FailOnTimeout]
final class PerformCheck implements Job, ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Its first run builds an image, which takes minutes on a small server, so it never holds the short jobs.
     */
    public string $connection = 'long';

    /**
     * A stopped attempt is replaced by the scheduler once its reservation expires.
     */
    public int $tries = 1;

    /**
     * The worker stops before the reservation expires.
     */
    public int $timeout = BoundedCheck::JOB_SECONDS_LIMIT;

    public function __construct(
        public readonly string $automationId,
        public readonly string $attempt,
        public readonly int $version,
        public readonly bool $manual = false,
    ) {}

    /**
     * Finishes only the reserved attempt against the approved definition.
     */
    public function handle(
        CommandBus $commands,
        ActorResolver $actors,
        WorkAccess $access,
        CheckRunnerRegistry $runners,
        ActionRegistry $actions,
    ): void {
        if ($this->isGone()) {
            return;
        }

        $begin = new BeginCheckCommand($this->automationId, $this->attempt);

        if (! $commands->dispatch($begin)) {
            return;
        }

        foreach (Automation::findById($this->automationId) as $automation) {
            if ($automation->check_attempt->select($this->attempt)->isEmpty()) {
                return;
            }

            if ($this->isNoLongerAsked($automation, $actions)) {
                $commands->dispatch(new DeleteAutomationCommand($this->automationId));

                return;
            }

            $result = CheckResultData::waiting();

            if ($this->isWanted($automation)) {
                if ($access->allows($automation)) {
                    $result = $this->run($automation, $actors, $runners, $actions);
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
     * Whether the automation opens on a pass and what set it up asks for its command no more.
     */
    private function isNoLongerAsked(Automation $automation, ActionRegistry $actions): bool
    {
        foreach ($this->openerOf($automation, $actions) as $opener) {
            foreach ($automation->trigger->check() as $check) {
                return ! $opener->isStillWanted($automation->id, $automation->actor_id, $check);
            }

            return true;
        }

        return false;
    }

    /**
     * The action of an automation that opens on a pass.
     *
     * @param  Automation  $automation
     * @param  ActionRegistry  $actions
     * @return Option<OpensOnPass>
     */
    private function openerOf(Automation $automation, ActionRegistry $actions): Option
    {
        return $actions->available($automation->action->key)->flatMap(self::asOpener(...));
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
    private function run(
        Automation $automation,
        ActorResolver $actors,
        CheckRunnerRegistry $runners,
        ActionRegistry $actions,
    ): CheckResultData {
        $actor = $actors->actorOf($automation->actor_id);
        $trigger = $automation->trigger;

        try {
            $check = $trigger->check()->get();

            if ($this->openerOf($automation, $actions)->isDefined()) {
                return $runners->runReadOnly($actor, $check);
            }

            return $runners->run($actor, $check);
        } catch (AuthorizationException) {
            return CheckResultData::waiting();
        }
    }

    /**
     * The action when it opens on a pass.
     *
     * @param  object  $action
     * @return Option<OpensOnPass>
     */
    private static function asOpener(object $action): Option
    {
        if (! $action instanceof OpensOnPass) {
            return new None();
        }

        return new Some($action);
    }
}
