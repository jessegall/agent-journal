<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

/**
 * Whether a plugin is installed in the journal.
 */
enum PluginStatus: string
{
    case Installed = 'installed';
    case Removed = 'removed';
}
