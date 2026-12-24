<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Domain\Automation\Commands\RunCheck\RunCheckCommand;
use Domain\Automation\Data\CheckDisplayData;
use Domain\Automation\Data\CheckStateData;
use Domain\Automation\Data\CheckTriggerData;
use Domain\Automation\Enums\CheckStatus;
use Domain\Automation\Models\Automation;
use Domain\Automation\Policies\AutomationPolicy;
use Domain\Automation\Support\AutomationAccess;
use Domain\Automation\Support\CheckRunners;

/**
 * Presents check status and output to a viewer authorized for its folder.
 */
final readonly class CheckDisplay
{
    public function __construct(
        private AutomationPolicy $policy,
        private AutomationAccess $access,
        private CheckRunners $runners,
    ) {}

    /**
     * @return Option<CheckDisplayData> The readable result, including a check that has yet to run.
     */
    public function of(Actor $viewer, Automation $automation): Option
    {
        $visible = $automation->trigger->check()->isDefined()
            && $this->policy->view($viewer, $automation)
            && $this->access->mayRunCheck($viewer, $automation);

        return Option::when($visible, fn (): CheckDisplayData => $this->dataOf($viewer, $automation));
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

        $status = $isRunning
            ? Option::fromValue(CheckStatus::Running)
            : $state->map(static fn (CheckStateData $one): CheckStatus => $one->result->status);

        $label = $status->map(static fn (CheckStatus $one): string => $one->label())
            ->getOrElse(__('automation.check.status.new'));

        $canRun = ! $isRunning && $automation->decision->permitsWork() && $this->policy->update($viewer, $automation);
        $run = Option::when($canRun, static fn (): PageActionData => self::runAction($automation));

        $at = $automation->checkStartedAt()->orElse(
            $state->flatMap(static fn (CheckStateData $one): Option => Option::fromValue($one->at)),
        );

        return new CheckDisplayData(
            $status,
            $at,
            $label,
            $state->map(static fn (CheckStateData $one): string => $one->result->output)->getOrElse(''),
            $state->map(static fn (CheckStateData $one): string => $one->result->ending())->getOrElse(''),
            $run,
            $automation->trigger->check()->flatMap(
                fn (CheckTriggerData $check): Option => $this->runners->nameOf($check->targetReference()),
            ),
        );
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
