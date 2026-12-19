<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Data\ReaderStateData;
use App\Http\Enums\IconMark;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Data\RecordCardValueData;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of a plan: its number, title and status, with how many of its tasks are done as its value.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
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
     * The card of the plan, read with its task counts: its status as the badge, how many tasks are done as its value, and
     * a mark once it ended.
     */
    public static function fromPlan(Plan $plan): self
    {
        $badge = ReaderStateData::from([
            'label' => $plan->status->label(),
            'tone' => $plan->status->tone(),
        ]);

        $status = $plan->status->isEnded() ? RecordCardStatus::Ended : RecordCardStatus::Open;

        $card = new self(
            __('plans.card.from_plan.label', ['number' => $plan->number]),
            $plan->title,
            $badge,
            $status,
            route('plans.show', $plan->id),
        );

        return self::markedOf($plan, $card->withValue(RecordCardValueData::text($plan->progressLine())));
    }

    /**
     * The card with a tick once the plan was completed and an ended mark once it was cancelled.
     */
    private static function markedOf(Plan $plan, self $card): self
    {
        return match ($plan->status) {
            PlanStatus::Completed => $card->withMark(IconMark::Done),
            PlanStatus::Cancelled => $card->withMark(IconMark::Ended),
            default => $card,
        };
    }
}
