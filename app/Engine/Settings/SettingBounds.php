<?php

declare(strict_types=1);

namespace App\Engine\Settings;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Settings\Exceptions\SettingRefused;

/**
 * The numbers a setting may not go below or above, as other settings stand now.
 */
final class SettingBounds extends JournalDto
{
    /**
     * @param  Option<int>  $least
     * @param  Option<int>  $most
     */
    public function __construct(
        public readonly Option $least = new None(),
        public readonly Option $most = new None(),
    ) {}

    /**
     * Refuses a number outside the bounds.
     */
    public function assertHolds(int $value): void
    {
        foreach ($this->least as $least) {
            if ($value < $least) {
                throw SettingRefused::below($least);
            }
        }

        foreach ($this->most as $most) {
            if ($value > $most) {
                throw SettingRefused::above($most);
            }
        }
    }
}
