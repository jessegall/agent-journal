<?php

declare(strict_types=1);

namespace App\Engine\Health\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How a measure stands against its limit, the worst first.
 */
#[TypeScript]
enum HealthStatus: string
{
    use ComparesSelf;
    case Over = 'over';
    case Near = 'near';
    case Ignored = 'ignored';
    case Fine = 'fine';

    /**
     * What the group of the measures in this state is called.
     */
    public function label(): string
    {
        return match ($this) {
            self::Over => __('core.engine.health.status.over'),
            self::Near => __('core.engine.health.status.near'),
            self::Ignored => __('core.engine.health.status.ignored'),
            self::Fine => __('core.engine.health.status.fine'),
        };
    }
}
