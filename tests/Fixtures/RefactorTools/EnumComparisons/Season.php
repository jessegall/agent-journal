<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\EnumComparisons;

enum Season: string
{
    case Summer = 'summer';
    case Winter = 'winter';
    case Spring = 'spring';
    case Autumn = 'autumn';
}
