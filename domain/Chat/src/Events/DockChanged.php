<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Deprecated\Http\Navigation\Contracts\AgentActivityUpdate;

/**
 * A source was docked in a chat or undocked from it. Raised after the commit; both sides' pages read their
 * dock again, and nothing about the source travels with it.
 *
 * @deprecated
 */
final readonly class DockChanged implements AgentActivityUpdate, ChatEvent
{
    public function __construct(public string $inboxId) {}
}
