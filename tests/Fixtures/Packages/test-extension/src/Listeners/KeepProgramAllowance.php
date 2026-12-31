<?php

declare(strict_types=1);

namespace Domain\TestExtension\Listeners;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Settings\Events\SettingUpdated;
use App\Engine\Settings\Settings;
use Domain\TestExtension\Models\ProgramAllowance;

/**
 * Keeps who switched on that the extension may add programs.
 */
final readonly class KeepProgramAllowance
{
    /**
     * The setting by which a user lets the extension add programs.
     */
    public const string SETTING = 'test_extension.add_programs';

    public function __construct(private Settings $settings, private CurrentActor $current) {}

    /**
     * Keeps the acting user while the setting is on.
     */
    public function handle(SettingUpdated $updated): void
    {
        if ($updated->key !== self::SETTING || ! $this->settings->switchOf(self::SETTING)) {
            return;
        }

        ProgramAllowance::keep($this->current->actor());
    }
}
