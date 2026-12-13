<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Enums\Icon;
use App\Http\Data\ReaderStateData;
use App\Http\Data\RecordCardData;
use App\Http\Enums\RecordCardStatus;
use Domain\Plans\Models\Plan;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of a plan: its number, title and status with how many of its tasks are done.
 */
#[TypeScript]
final class PlanCardData extends RecordCardData
{
    public function __construct(
        string $label,
        string $title,
        ReaderStateData $badge,
        RecordCardStatus $status,
        string $href,
    ) {
        parent::__construct($label, $title, Icon::Flag, $badge, $status, $href);
    }

    /**
     * The card of the plan, read with its task counts.
     */
    public static function fromPlan(Plan $plan): self
    {
        $badgeLabel = __('plans.card.from_plan.badge', [
            'status' => $plan->status->label(),
            'progress' => $plan->progressLine(),
        ]);

        $badge = ReaderStateData::from(['label' => $badgeLabel, 'tone' => $plan->status->tone()]);
        $status = $plan->status->isEnded() ? RecordCardStatus::Ended : RecordCardStatus::Open;
        $href = route('plans.show', $plan->id);

        return new self(
            __('plans.card.from_plan.label', ['number' => $plan->number]),
            $plan->title,
            $badge,
            $status,
            $href,
        );
    }
}
