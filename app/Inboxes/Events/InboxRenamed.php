<?php

declare(strict_types=1);

namespace App\Inboxes\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\ClientUpdate;
use App\Http\Navigation\Support\Contracts\Events\InboxScopedFact;

final readonly class InboxRenamed implements InboxEvent, ClientUpdate, InboxScopedFact
{
    use DefersUntilCommit;

    public function __construct(public string $inboxId) {}

    public function scopedInboxId(): string
    {
        return $this->inboxId;
    }
}
