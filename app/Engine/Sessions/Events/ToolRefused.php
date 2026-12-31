<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Attributes\RawData;
use App\Engine\Sessions\Dto\RunOrigin;

/**
 * A tool an agent called was refused before its command changed anything.
 */
final readonly class ToolRefused
{
    /**
     * @param  string  $toolName
     * @param  RunOrigin  $origin
     * @param  string  $reason
     * @param  array<string, mixed>  $callMeta  what the driver said of the call, such as its own id for it
     */
    public function __construct(
        public string $toolName,
        public RunOrigin $origin,
        public string $reason,
        #[RawData('what the driver said of the call, as it came in')]
        public array $callMeta = [],
    ) {}
}
