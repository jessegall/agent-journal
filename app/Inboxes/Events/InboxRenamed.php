<?php

declare(strict_types=1);

namespace App\Inboxes\Events;

use App\Http\Navigation\Contracts\AgentActivityUpdate;
use App\Http\Navigation\Support\Contracts\Events\InboxScopedFact;

/**
 * @deprecated
 */
final readonly class InboxRenamed implements AgentActivityUpdate, InboxEvent, InboxScopedFact
{
    public function __construct(public string $inboxId) {}

    public function scopedInboxId(): string
    {
        return $this->inboxId;
    }
}
