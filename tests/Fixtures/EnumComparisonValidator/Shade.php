<?php

declare(strict_types=1);

namespace Tests\Fixtures\EnumComparisonValidator;

use App\Engine\Domains\Concerns\ComparesSelf;

enum Shade: string
{
    use ComparesSelf;

    case Dark = 'dark';
    case Pale = 'pale';
}
