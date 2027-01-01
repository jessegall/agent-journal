<?php

declare(strict_types=1);

namespace Domain\Demos\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a demo keeps of what was typed into it.
 */
enum DemoDataChoice: string
{
    use ComparesSelf;

    case Fresh = 'fresh';
}
