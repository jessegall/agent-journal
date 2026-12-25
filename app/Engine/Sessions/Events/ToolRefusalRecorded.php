<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * A tool of the journal refused what an agent asked of it, and the reason was kept with that request. Some drivers, such
 * as Codex, say nothing more of a tool that failed.
 */
final readonly class ToolRefusalRecorded implements BusMessage
{
    /**
     * @param  string  $requestId  the id of the hook call that requested the tool
     */
    public function __construct(public string $requestId) {}
}
