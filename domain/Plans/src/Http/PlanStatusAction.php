<?php

declare(strict_types=1);

namespace Domain\Plans\Http;

use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use App\Http\Pages\Contracts\RecordAction;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Enums\PlanStatus;
use Override;

/**
 * An action of a plan's reader that moves the plan to another status: Start, Finish or Cancel.
 */
enum PlanStatusAction: string implements RecordAction
{
    case Start = 'start';
    case Finish = 'finish';
    case Cancel = 'cancel';

    private const string CANCEL_QUESTION = 'Cancel this plan? Its tasks stay.';

    /**
     * The actions a plan in this status offers, the leading one first.
     *
     * @return list<self>
     */
    public static function offeredFor(PlanStatus $status): array
    {
        return match ($status) {
            PlanStatus::Draft => [
                self::Start,
                self::Cancel,
            ],
            PlanStatus::Started => [
                self::Finish,
                self::Cancel,
            ],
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
            self::Start, self::Finish => $actions->withPrimaryAction($action),
            self::Cancel => $actions->withAction($action->withConfirm(self::CANCEL_QUESTION)),
        };
    }

    /**
     * The action's word on its button.
     */
    public function label(): string
    {
        return match ($this) {
            self::Start => 'Start',
            self::Finish => 'Finish',
            self::Cancel => 'Cancel plan',
        };
    }

    /**
     * The status the action moves the plan to.
     */
    private function status(): PlanStatus
    {
        return match ($this) {
            self::Start => PlanStatus::Started,
            self::Finish => PlanStatus::Completed,
            self::Cancel => PlanStatus::Cancelled,
        };
    }
}
