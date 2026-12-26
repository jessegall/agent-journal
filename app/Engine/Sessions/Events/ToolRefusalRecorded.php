<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * A tool's failure was kept with its request because the driver sent no finish hook.
 */
final readonly class ToolRefusalRecorded implements BusMessage
{
    /**
     * @param  string  $requestId  the id of the hook call that requested the tool
     */
    public function __construct(public string $requestId) {}
}
