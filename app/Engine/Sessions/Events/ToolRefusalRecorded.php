<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * The reason why a tool of the journal refused a request was kept with that request. A driver such as Codex sends no end
 * of a tool that failed.
 */
final readonly class ToolRefusalRecorded implements BusMessage
{
    /**
     * @param  string  $requestId  the id of the hook call that requested the tool
     */
    public function __construct(public string $requestId) {}
}
