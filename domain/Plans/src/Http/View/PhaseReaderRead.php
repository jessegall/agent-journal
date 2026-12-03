<?php

declare(strict_types=1);

namespace Domain\Plans\Http\View;

use App\Support\Time\Contracts\VerificationTiming;
use Domain\Plans\Data\PhaseCheckData;
use Domain\Plans\Data\PhaseReaderData;
use Domain\Plans\Http\Requests\PhaseRequest;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\PhaseCheck;
use Domain\Plans\Support\PlanOutline;
use Spatie\LaravelData\Optional;

/**
 * One phase read for its reader beside the plans: its plan, progress, whether it is current, whether checks may run,
 * its latest check receipt and its tasks a page at a time.
 */
final readonly class PhaseReaderRead
{
    public function __construct(private PlanOutline $outline, private VerificationTiming $timing) {}

    public function read(PhaseRequest $input): PhaseReaderData
    {

        $phase = $input->phase();
        $ask = $input->outlinePageAsk();
        $progress = $phase->progress;

        return PhaseReaderData::build()
            ->planNumber((string) $phase->plan->number)
            ->planTitle($phase->plan->title)
            ->number((string) $phase->number)
            ->title($phase->title)
            ->finishedTasks($progress->finished)
            ->cancelledTasks($progress->cancelled)
            ->totalTasks($progress->total)
            ->isCurrent(
                (Phase::resolveCurrentNumbersOf(
                    [$phase->plan_id],
                )[$phase->plan_id] ?? null) === $phase->number,
            )
            ->canRunChecks($this->timing->forCaller()->isAllowed())
            ->tasks($this->outline->tasksOf($phase, $ask->tasksAfter, $ask->revision))
            ->checkReceipt(self::checkReceiptOf($phase))
            ->finish();
    }

    /**
     * The phase's latest check receipt, and whether it came after the phase's tallies last moved, which a placed or
     * changed task does.
     */
    private static function checkReceiptOf(Phase $phase): PhaseCheckData|Optional
    {
        $phaseResource = $phase->asResource();

        $check = PhaseCheck::query()->ofPhase($phase)->newestRecordedFirst()->first();

        if ($check === null) {
            return Optional::create();
        }

        return PhaseCheckData::from([
            'operation' => $check->operation,
            'outcome' => $check->outcome,
            'recordedAt' => $check->recorded_at,
            'isAfterLastChange' => $phaseResource->updatedAt === null
                || $check->recorded_at->greaterThanOrEqualTo($phaseResource->updatedAt),
        ]);
    }
}
