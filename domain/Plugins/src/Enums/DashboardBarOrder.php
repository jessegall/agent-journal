<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How the bars of a dashboard are ordered: the highest value first, or as the plugin gives them.
 */
#[TypeScript]
enum DashboardBarOrder: string
{
    use ComparesSelf;

    case Value = 'value';
    case Given = 'given';
}
