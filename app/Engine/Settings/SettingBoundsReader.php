<?php

declare(strict_types=1);

namespace App\Engine\Settings;

use App\Engine\Settings\Contracts\Settings;

/**
 * Reads the bounds of a setting from the settings it names.
 */
final readonly class SettingBoundsReader
{
    public function __construct(private Settings $settings) {}

    /**
     * The bounds of the declared setting; none of either for one that names no other.
     */
    public function of(SettingDeclaration $declaration): SettingBounds
    {
        return new SettingBounds(
            $declaration->notBelow->map($this->settings->numberOf(...)),
            $declaration->notAbove->map($this->settings->numberOf(...)),
        );
    }
}
