<?php

declare(strict_types=1);

namespace Domain\Tasks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How many of its waits must be met before it opens.
 */
enum OpensWhen: string
{
    use ComparesSelf;

    case All = 'all';
    case Any = 'any';
}
