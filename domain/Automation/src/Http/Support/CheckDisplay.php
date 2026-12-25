<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\PageActionData;
use Domain\Automation\Commands\RunCheck\RunCheckCommand;
use Domain\Automation\Data\CheckDisplayData;
use Domain\Automation\Data\CheckResultData;
use Domain\Automation\Data\CheckStateData;
use Domain\Automation\Data\CheckTriggerData;
use Domain\Automation\Enums\CheckStatus;
use Domain\Automation\Models\Automation;
use Domain\Automation\Policies\AutomationPolicy;
use Domain\Automation\Support\AutomationAccess;
use Domain\Automation\Support\CheckRunnerRegistry;

/**
 * Presents check status and output to a viewer authorized for its folder.
 */
final readonly class CheckDisplay
{
    public function __construct(
        private AutomationPolicy $policy,
        private AutomationAccess $access,
        private CheckRunnerRegistry $runners,
    ) {}

    /**
     * @param  Actor  $viewer
     * @param  Automation  $automation
     * @return Option<CheckDisplayData> The readable result, including a check that has yet to run.
     */
    public function of(Actor $viewer, Automation $automation): Option
    {
        $trigger = $automation->trigger;

        $isVisible = $trigger->isCheck()
            && $this->policy->view($viewer, $automation)
            && $this->access->mayRunCheck($viewer, $automation);

        return Option::when($isVisible, fn (): CheckDisplayData => $this->dataOf($viewer, $automation));
    }

    /**
     * The readable results of those among the automations that check something, by the id of the automation.
     *
     * @param  Actor  $viewer
     * @param  list<string>  $ids
     * @return array<string, CheckDisplayData>
     */
    public function displaysOf(Actor $viewer, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $displays = [];

        foreach (Automation::query()->whereKey($ids)->get() as $automation) {
            foreach ($this->of($viewer, $automation) as $display) {
                $displays[$automation->id] = $display;
            }
        }

        return $displays;
    }

    /**
     * The display of a check in a readable folder.
     */
    private function dataOf(Actor $viewer, Automation $automation): CheckDisplayData
    {
        $state = $automation->check_state;
        $isRunning = $automation->check_attempt->isDefined();
        $result = $state->map(static fn (CheckStateData $one): CheckResultData => $one->result);
        $status = $result->map(static fn (CheckResultData $one): CheckStatus => $one->status);

        if ($isRunning) {
            $status = new Some(CheckStatus::Running);
        }

        $label = $status->map(static fn (CheckStatus $one): string => $one->label())
            ->getOrElse(__('automation.check.status.new'));

        $canRun = ! $isRunning && $automation->decision->permitsWork() && $this->policy->update($viewer, $automation);
        $run = Option::when($canRun, static fn (): PageActionData => self::runAction($automation));

        $at = $automation->checkStartedAt()->orElse(
            $state->flatMap(static fn (CheckStateData $one): Option => Option::fromValue($one->at)),
        );

        $trigger = $automation->trigger;

        return CheckDisplayData::from([
            'status' => $status,
            'at' => $at,
            'label' => $label,
            'output' => $result->map(static fn (CheckResultData $one): string => $one->output)->getOrElse(''),
            'reason' => $result->map(static fn (CheckResultData $one): string => $one->ending())->getOrElse(''),
            'run' => $run,
            'targetName' => $trigger->check()->flatMap($this->targetNameOf(...)),
        ]);
    }

    /**
     * The name of the folder or agent the check runs in.
     *
     * @param  CheckTriggerData  $check
     * @return Option<string>
     */
    private function targetNameOf(CheckTriggerData $check): Option
    {
        return $this->runners->nameOf($check->targetReference());
    }

    /**
     * Requests one check of the displayed version.
     */
    private static function runAction(Automation $automation): PageActionData
    {
        return PageActionData::ofCommand(
            __('automation.check.run'),
            RunCheckCommand::class,
            $automation->id,
            ['version' => $automation->version],
        );
    }
}
