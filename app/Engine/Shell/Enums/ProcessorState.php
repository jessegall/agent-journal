<?php

declare(strict_types=1);

namespace App\Engine\Shell\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Whether Health says the processor is full.
 */
enum ProcessorState: string
{
    use ComparesSelf;
    case Full = 'full';
    case Free = 'free';
}
