<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Settings\Contracts\Settings;
use Domain\Automation\Models\Automation;

/**
 * Keeps the newest runs of each automation, as many as the setting says.
 */
final readonly class HistoryPruner
{
    /**
     * The setting with how many runs one automation keeps.
     */
    public const string KEPT = 'automation.kept_runs';

    public function __construct(private Settings $settings) {}

    /**
     * Deletes the runs of the automation beyond the newest ones, of which at least one stays.
     */
    public function prune(Automation $automation): void
    {
        $automation->keepNewestRuns($this->kept());
    }

    /** The count of settled runs to keep for each automation. */
    public function kept(): int
    {
        return max(1, $this->settings->numberOf(self::KEPT));
    }
}
