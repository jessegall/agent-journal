<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * A process goes to another machine and waits there until the files it runs from are stored.
 */
final readonly class ProcessFilesWanted implements BusMessage
{
    public function __construct(public string $processId, public string $runId, public string $machineId) {}
}
