<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Drivers\Concerns\KeyedByValue;
use App\Engine\Drivers\Contracts\DriverEffort;
use Spatie\TypeScriptTransformer\Attributes\Hidden;

/**
 * How hard Claude thinks, as its --effort flag takes it; the default first.
 */
#[Hidden]
enum Effort: string implements DriverEffort
{
    use ComparesSelf;
    use KeyedByValue;

    case Medium = 'medium';
    case Low = 'low';
    case High = 'high';
    case ExtraHigh = 'xhigh';
    case Max = 'max';
}
