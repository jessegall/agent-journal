<?php

declare(strict_types=1);

namespace App\Engine\Setups\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How far an actor came through a setup.
 */
#[TypeScript]
enum SetupRunStatus: string
{
    use ComparesSelf;
    case NotStarted = 'not_started';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Skipped = 'skipped';
    case Restarted = 'restarted';

    /**
     * The word for the status, as the setups list shows it.
     */
    public function label(): string
    {
        return match ($this) {
            self::NotStarted => __('core.engine.setups.run_status.label.not_started'),
            self::InProgress => __('core.engine.setups.run_status.label.in_progress'),
            self::Completed => __('core.engine.setups.run_status.label.completed'),
            self::Skipped => __('core.engine.setups.run_status.label.skipped'),
            self::Restarted => __('core.engine.setups.run_status.label.restarted'),
        };
    }

    /**
     * Whether a run with this status still has steps to go.
     */
    public function isOpen(): bool
    {
        return $this === self::InProgress || $this === self::Restarted;
    }
}
