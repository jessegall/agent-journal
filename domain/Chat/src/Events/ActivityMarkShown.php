<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

/**
 * A chat's activity mark shows a newer change of its source.
 *
 * @deprecated
 */
final readonly class ActivityMarkShown implements ChatEvent
{
    public function __construct(public string $inboxId, public string $markId) {}
}
