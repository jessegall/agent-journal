<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Drivers\Concerns\KeyedByValue;
use App\Engine\Drivers\Contracts\DriverEffort;
use Spatie\TypeScriptTransformer\Attributes\Hidden;

/**
 * How hard Codex reasons, as its model_reasoning_effort setting takes it; the default first.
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
    case Ultra = 'ultra';
}
