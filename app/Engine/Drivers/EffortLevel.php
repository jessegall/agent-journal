<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How much thinking an agent may put into its work; a provider offers some of these levels.
 */
enum EffortLevel: string
{
    use ComparesSelf;

    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
    case ExtraHigh = 'xhigh';
    case Max = 'max';
    case Ultra = 'ultra';

    /**
     * What the level is called on a screen.
     */
    public function label(): string
    {
        return match ($this) {
            self::Low => __('core.drivers.effort.low'),
            self::Medium => __('core.drivers.effort.medium'),
            self::High => __('core.drivers.effort.high'),
            self::ExtraHigh => __('core.drivers.effort.extra_high'),
            self::Max => __('core.drivers.effort.max'),
            self::Ultra => __('core.drivers.effort.ultra'),
        };
    }
}
