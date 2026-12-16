<?php

declare(strict_types=1);

namespace Domain\Toolkits\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where a catalogue entry comes from: it ships with the journal, or someone made it here.
 */
enum EntryOrigin: string
{
    use ComparesSelf;

    case Shipped = 'shipped';
    case Local = 'local';
}
