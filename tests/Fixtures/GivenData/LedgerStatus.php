<?php

declare(strict_types=1);

namespace Tests\Fixtures\GivenData;

enum LedgerStatus: string
{
    case Open = 'open';
    case Closed = 'closed';
}
