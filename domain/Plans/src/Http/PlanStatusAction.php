<?php

declare(strict_types=1);

namespace Domain\Plans\Http;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFormData;
use App\Http\Data\RecordReaderData;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Enums\PlanStatus;

/**
 * An action of a plan's reader that moves the plan to another status: Start, Finish or Cancel.
 */
enum PlanStatusAction: string
{
    case Start = 'start';
    case Finish = 'finish';
    case Cancel = 'cancel';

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
     * The reader with this action on it, opening its form for the plan.
     */
    public function addTo(RecordReaderData $reader, string $planId, int $number): RecordReaderData
    {
        $url = ReaderActionAddress::of(UpdatePlanCommand::class, $planId, ['status' => $this->status()]);
        $title = "{$this->label()} plan {$number}";
        $form = CreationFormData::of("plans.{$this->value}", $title, [], $this->submitLabel(), $url);

        return match ($this) {
            self::Start, self::Finish => $reader->withPrimaryFormAction($this->label(), $form),
            self::Cancel => $reader->withSecondaryFormAction($this->label(), $form),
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
            self::Cancel => 'Cancel',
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

    /**
     * The form's submit button.
     */
    private function submitLabel(): string
    {
        return match ($this) {
            self::Start => 'Start',
            self::Finish => 'Finish',
            self::Cancel => 'Cancel plan',
        };
    }
}
