<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How code uses a table, as fine as the table rules decide on.
 */
enum TableType: string
{
    use ComparesSelf;
    case Create = 'create';
    case Read = 'read';
    case ForeignKey = 'foreign-key';
    case Pivot = 'pivot';
    case ModelTable = 'model-table';
    case Change = 'change';
    case NotWritten = 'not-written';
    case PivotNotWritten = 'pivot-not-written';
}
