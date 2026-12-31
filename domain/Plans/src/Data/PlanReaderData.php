<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
use Carbon\CarbonImmutable;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\PlanYesReader;
use Illuminate\Container\Container;

/**
 * A plan as the reader beside its list shows it, built from the model.
 */
final class PlanReaderData extends RecordReaderData
{
    /**
     * The plan with its number, state with its progress beside it and brief; its page adds the phases.
     */
    public static function fromPlan(Plan $plan): RecordReaderData
    {
        $meta = __('plans.from_plan.with_meta', ['number' => $plan->number]);

        $reader = self::ofStatus($plan->title, Icon::Flag, $plan->status->iconStatus(), $meta)
            ->withBodyTitle(__('plans.reader.brief'))
            ->withFact($plan->standingLine())
            ->withMarkdownBodyWhenSet($plan->brief);

        foreach (Container::getInstance()->make(PlanYesReader::class)->yesOf($plan) as $yes) {
            return self::withYes($reader, $yes);
        }

        return $reader;
    }

    /**
     * The reader with the line that says whose yes approved the plan.
     */
    private static function withYes(RecordReaderData $reader, PlanYesData $yes): RecordReaderData
    {
        $updated = $reader->withTimeField($yes->label, CarbonImmutable::parse($yes->approvedAt));

        foreach ($yes->title as $title) {
            $updated = self::withRecord($updated, $yes, $title);
        }

        foreach ($yes->withdrawnAt as $withdrawnAt) {
            $updated = $updated->withTimeField($yes->takenBackLabel, CarbonImmutable::parse($withdrawnAt));
        }

        return $updated;
    }

    /**
     * The reader with the record the yes was about, linked when it has a page.
     */
    private static function withRecord(RecordReaderData $reader, PlanYesData $yes, string $title): RecordReaderData
    {
        foreach ($yes->href as $href) {
            return $reader->withLinkedField($yes->recordLabel, $title, $href);
        }

        return $reader->withField($yes->recordLabel, $title);
    }
}
