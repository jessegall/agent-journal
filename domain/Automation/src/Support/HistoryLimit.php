<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Settings\Contracts\Settings;
use Illuminate\Container\Attributes\Scoped;

/**
 * How many of its newest runs each automation keeps, as the setting says.
 */
#[Scoped]
final readonly class HistoryLimit
{
    /**
     * The setting with how many runs one automation keeps.
     */
    public const string KEPT = 'automation.kept_runs';

    public function __construct(private Settings $settings) {}

    /**
     * The count of settled runs to keep for each automation.
     */
    public function kept(): int
    {
        return max(1, $this->settings->numberOf(self::KEPT));
    }
}
