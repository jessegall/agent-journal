<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Http\Enums\StateTone;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Enums\PluginReleaseStatus;
use Domain\Plugins\Enums\ReviewStatus;
use Domain\Plugins\Models\PluginCheckRun;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A short state as a page shows it: its words and the tone they are written in.
 */
#[TypeScript]
final class StateLabelData extends JournalData
{
    public function __construct(public readonly string $label, public readonly StateTone $tone) {}

    /**
     * The state of a check run: its findings counted, or its outcome in a word.
     */
    public static function fromPluginCheckRun(PluginCheckRun $run): self
    {
        return new self(self::labelOf($run), self::toneOf($run->state));
    }

    /**
     * Where a release stands.
     */
    public static function fromPluginReleaseStatus(PluginReleaseStatus $status): self
    {
        return match ($status) {
            PluginReleaseStatus::Staged => new self(__('plugins.states.not_approved'), StateTone::Waiting),
            PluginReleaseStatus::Approved => new self(__('plugins.states.approved'), StateTone::Good),
            PluginReleaseStatus::Revoked => new self(__('plugins.states.revoked'), StateTone::Waiting),
        };
    }

    /**
     * Where a review stands.
     */
    public static function fromReviewStatus(ReviewStatus $state): self
    {
        return match ($state) {
            ReviewStatus::Running => new self(__('plugins.states.running'), StateTone::Busy),
            ReviewStatus::Given => new self(__('plugins.states.given'), StateTone::Good),
            ReviewStatus::Cancelled => new self(__('plugins.states.cancelled'), StateTone::Waiting),
            ReviewStatus::Late => new self(__('plugins.states.late'), StateTone::Warn),
        };
    }

    /**
     * The words of a run's state.
     */
    private static function labelOf(PluginCheckRun $run): string
    {
        return match ($run->state) {
            CheckRunState::Queued => __('plugins.states.queued'),
            CheckRunState::Running => __('plugins.states.running'),
            CheckRunState::Passed => __('plugins.states.passed'),
            CheckRunState::Findings => trans_choice('plugins.states.findings', $run->findings_count),
            CheckRunState::Incomplete => __('plugins.states.incomplete'),
            CheckRunState::Failed => $run->isUnavailable()
                ? __('plugins.states.unavailable')
                : __('plugins.states.failed'),
            CheckRunState::Cancelled => __('plugins.states.cancelled'),
        };
    }

    /**
     * The tone of a run's state.
     */
    private static function toneOf(CheckRunState $state): StateTone
    {
        return match ($state) {
            CheckRunState::Queued, CheckRunState::Cancelled => StateTone::Waiting,
            CheckRunState::Running => StateTone::Busy,
            CheckRunState::Passed => StateTone::Good,
            CheckRunState::Findings, CheckRunState::Incomplete => StateTone::Warn,
            CheckRunState::Failed => StateTone::Danger,
        };
    }
}
