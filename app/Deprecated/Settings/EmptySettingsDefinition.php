<?php

declare(strict_types=1);

namespace App\Deprecated\Settings;

use App\Deprecated\Settings\Contracts\SettingsDefinition;

/**
 * The definition of an owner that declares no settings.
 *
 * @deprecated
 */
final class EmptySettingsDefinition implements SettingsDefinition
{
    public function groups(): array
    {
        return [];
    }
}
