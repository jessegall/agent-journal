<?php

declare(strict_types=1);

namespace Tests\Fixtures\EnumColumnValues;

/**
 * The states a fixture shelf can be in.
 */
enum ShelfState: string
{
    case Open = 'open';
    case Closed = 'closed';
}
