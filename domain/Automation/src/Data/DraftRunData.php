<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Models\AutomationRun;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The last time a draft was tried: when, and how it ended.
 */
#[TypeScript]
final class DraftRunData extends JournalData
{
    /**
     * @param  string  $at
     * @param  RunStatus  $status
     * @param  string  $label
     * @param  Option<string>  $reason  why it failed
     */
    public function __construct(
        public readonly string $at,
        public readonly RunStatus $status,
        public readonly string $label,
        public readonly Option $reason = new None(),
    ) {}

    /**
     * The run, in the words of its status.
     */
    public static function of(AutomationRun $run): self
    {
        $at = CarbonImmutable::parse($run->scheduled_at)->toIso8601String();

        return new self($at, $run->status, $run->status->label(), $run->reason);
    }

    /**
     * A check that was started and still runs.
     */
    public static function started(): self
    {
        $status = RunStatus::Waiting;

        return new self(CarbonImmutable::now()->toIso8601String(), $status, $status->label());
    }
}
