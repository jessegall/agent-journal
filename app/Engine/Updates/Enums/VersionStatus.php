<?php

declare(strict_types=1);

namespace App\Engine\Updates\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where the journal's version stands against the newest one of its branch, as the Updates panel shows it.
 */
enum VersionStatus: string
{
    use ComparesSelf;
    case UpToDate = 'up_to_date';
    case NewerReady = 'newer_ready';
    case Updating = 'updating';
    case Failed = 'failed';

    /**
     * The state as the owner reads it.
     */
    public function label(): string
    {
        return match ($this) {
            self::UpToDate => __('core.engine.updates.update_state.label.up_to_date'),
            self::NewerReady => __('core.engine.updates.update_state.label.newer_ready'),
            self::Updating => __('core.engine.updates.update_state.label.updating'),
            self::Failed => __('core.engine.updates.update_state.label.failed'),
        };
    }
}
