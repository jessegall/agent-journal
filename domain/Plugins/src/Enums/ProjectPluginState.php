<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

/**
 * Whether a plugin works for a project: every project starts off and needs its own approval.
 */
enum ProjectPluginState: string
{
    case Off = 'off';
    case On = 'on';
}
