<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The lists the plugins of the journal stand in: those that need the owner, and the others.
 */
enum PluginSection: string
{
    use ComparesSelf;

    case NeedsYou = 'needs_you';
    case Installed = 'installed';

    /**
     * The name of the list.
     */
    public function label(): string
    {
        return match ($this) {
            self::NeedsYou => __('plugins.list.needs_you'),
            self::Installed => __('plugins.list.installed'),
        };
    }
}
