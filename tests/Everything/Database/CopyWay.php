<?php

declare(strict_types=1);

namespace Tests\Everything\Database;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How the copies of a record hang together with the copies of the others.
 */
enum CopyWay: string
{
    use ComparesSelf;

    /**
     * Each copy belongs to the copies with the same number of the records it names, so every record gets some of its
     * own.
     */
    case Apart = 'a';

    /**
     * All copies belong to the records the first one belongs to, so one record gets very many.
     */
    case Together = 't';
}
