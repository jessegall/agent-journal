<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How the button of a dashboard stands: nobody pressed it, its tool runs, or how that ended.
 */
#[TypeScript]
enum DashboardButtonStatus: string
{
    use ComparesSelf;

    case Rest = 'rest';
    case Busy = 'busy';
    case Done = 'done';
    case Failed = 'failed';
}
