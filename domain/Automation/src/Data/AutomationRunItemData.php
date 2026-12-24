<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Models\AutomationRun;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One run in the history of an automation: when and why it went off, and what it did or why not.
 */
#[TypeScript]
final class AutomationRunItemData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $at  the time it was meant for, or the first of the times that were skipped
     * @param  Option<string>  $until  the last of the times that were skipped
     * @param  Option<string>  $startedAt  when it went off, if that was later than its time
     * @param  string  $cause
     * @param  string  $outcome
     * @param  bool  $hasFailed
     * @param  bool  $hasSucceeded
     * @param  Option<string>  $reason  why it failed
     * @param  Option<string>  $href  the address of what it did
     * @param  Option<PageActionData>  $tryAgain  none unless it failed and the viewer may change the automation
     * @param  Option<string>  $output  the check output visible to the viewer
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $at,
        public readonly Option $until,
        public readonly Option $startedAt,
        public readonly string $cause,
        public readonly string $outcome,
        public readonly bool $hasFailed,
        public readonly bool $hasSucceeded,
        public readonly Option $reason,
        public readonly Option $href,
        public readonly Option $tryAgain,
        public readonly Option $output = new None(),
    ) {}

    /**
     * The run, with how it ended in words.
     *
     * @param  AutomationRun  $run
     * @param  string  $outcome
     * @param  Option<string>  $href
     * @param  Option<PageActionData>  $tryAgain
     * @param  Option<string>  $output
     * @return self
     */
    public static function ofRun(
        AutomationRun $run,
        string $outcome,
        Option $href,
        Option $tryAgain,
        Option $output = new None(),
    ): self {
        $until = $run->scheduled_until->map(self::timeText(...));
        $startedAt = $run->lateStart()->map(self::timeText(...));

        return new self(
            id: $run->id,
            at: self::timeText($run->scheduled_at),
            until: $until,
            startedAt: $startedAt,
            cause: $run->cause->label(),
            outcome: $outcome,
            hasFailed: $run->status->is(RunStatus::Failed),
            hasSucceeded: $run->status->is(RunStatus::Succeeded),
            reason: $run->reason,
            href: $href,
            tryAgain: $tryAgain,
            output: $output,
        );
    }

    /**
     * The time as a page reads it.
     */
    private static function timeText(CarbonInterface|string $time): string
    {
        return CarbonImmutable::parse($time)->toIso8601ZuluString();
    }
}
