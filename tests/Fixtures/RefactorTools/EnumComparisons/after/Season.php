<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\EnumComparisons;

use App\Engine\Domains\Concerns\ComparesSelf;
enum Season: string
{
    use ComparesSelf;
    case Summer = 'summer';
    case Winter = 'winter';
    case Spring = 'spring';
    case Autumn = 'autumn';
}
