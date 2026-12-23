<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * A wrapped segment of a shell line stopped. It changes no process by itself, so no page reads its processes again for it.
 */
final readonly class ShellSegmentStopped implements BusMessage
{
    public function __construct(public string $segmentId, public int $exitCode) {}
}
