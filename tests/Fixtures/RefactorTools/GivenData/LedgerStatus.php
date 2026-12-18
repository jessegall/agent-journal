<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\GivenData;

enum LedgerStatus: string
{
    case Open = 'open';
    case Closed = 'closed';
}
