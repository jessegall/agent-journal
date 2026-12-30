<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

use App\Engine\Bus\Contracts\BusMessage;
use Domain\Core\Agents\Contracts\AgentNotice;

/**
 * Something keeps the copy an agent asked to remove.
 */
final readonly class CopyKeptReported implements BusMessage
{
    private function __construct(public string $actorId, public string $source, public string $line) {}

    /**
     * The news a notice holds.
     */
    public static function ofNotice(AgentNotice $notice): self
    {
        return new self($notice->actorId(), $notice->source(), $notice->text());
    }
}
