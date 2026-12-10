<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Contracts;

use App\Deprecated\Settings\Declarations\SettingGroup;
use App\Deprecated\Settings\Declarations\ToggleGroup;

/**
 * The settings one owner declares, in groups.
 *
 * @deprecated
 */
interface SettingsDefinition
{
    /**
     * @return list<SettingGroup|ToggleGroup>
     */
    public function groups(): array;
}
