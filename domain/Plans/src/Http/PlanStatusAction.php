<?php

declare(strict_types=1);

namespace Domain\Plans\Http;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use App\Http\Pages\Contracts\RecordAction;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Enums\PlanStatus;
use Override;

/**
 * An action of a plan's reader that moves the plan to another status: Approve, Back to draft, Finish or Cancel.
 */
enum PlanStatusAction: string implements RecordAction
{
    use ComparesSelf;
    case Approve = 'approve';
    case BackToDraft = 'back_to_draft';
    case Finish = 'finish';
    case Cancel = 'cancel';

    /**
     * The actions a plan in this status offers, the leading one first.
     *
     * @param  PlanStatus  $status
     * @return list<self>
     */
    public static function offeredFor(PlanStatus $status): array
    {
        return match ($status) {
            PlanStatus::Draft => [self::Cancel],
            PlanStatus::AwaitingApproval => [self::Approve, self::BackToDraft, self::Cancel],
            PlanStatus::Approved => [self::BackToDraft, self::Cancel],
            PlanStatus::Started => [self::Finish, self::Cancel],
            PlanStatus::Completed, PlanStatus::Cancelled => [],
        };
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(RecordActionsData $actions, string $recordId): RecordActionsData
    {
        $values = ['status' => $this->status()];
        $action = PageActionData::ofCommand($this->label(), UpdatePlanCommand::class, $recordId, $values);

        return match ($this) {
            self::Approve, self::Finish => $actions->withPrimaryAction($action),
            self::BackToDraft => $actions->withAction($action),
            self::Cancel => $actions->withAction($action->withConfirm(__('plans.status_action.cancel_question'))->asDangerous()),
        };
    }

    /**
     * The action's word on its button.
     */
    public function label(): string
    {
        return match ($this) {
            self::Approve => __('plans.status_action.label.approve'),
            self::BackToDraft => __('plans.status_action.label.back_to_draft'),
            self::Finish => __('plans.status_action.label.finish'),
            self::Cancel => __('plans.status_action.label.cancel_plan'),
        };
    }

    /**
     * The status the action moves the plan to.
     */
    private function status(): PlanStatus
    {
        return match ($this) {
            self::Approve => PlanStatus::Approved,
            self::BackToDraft => PlanStatus::Draft,
            self::Finish => PlanStatus::Completed,
            self::Cancel => PlanStatus::Cancelled,
        };
    }
}
