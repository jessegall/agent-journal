<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;
use Carbon\CarbonImmutable;

/**
 * The time came to look whether an agent took its news.
 */
final readonly class UntakenNewsDue implements BusMessage
{
    public function __construct(public string $actorId, public CarbonImmutable $dueAt) {}
}
