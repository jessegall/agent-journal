<?php

declare(strict_types=1);

namespace App\Engine\SystemLog\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An error was logged, or a warning that a part of the journal could not do its work.
 */
final readonly class SystemLogFailureRecorded implements BusMessage
{
    public function __construct(public string $entryId) {}
}
