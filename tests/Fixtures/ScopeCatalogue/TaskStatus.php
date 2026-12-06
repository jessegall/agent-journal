<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScopeCatalogue;

/**
 * The statuses of another subject, which a folder never has.
 */
enum TaskStatus: string
{
    case Open = 'open';
}
