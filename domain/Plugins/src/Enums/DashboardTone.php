<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The small sign beside a value of a dashboard: none, that it is good, that it needs a look, or that it is wrong.
 */
#[TypeScript]
enum DashboardTone: string
{
    use ComparesSelf;

    case Neutral = 'neutral';
    case Good = 'good';
    case Warn = 'warn';
    case Danger = 'danger';
}
