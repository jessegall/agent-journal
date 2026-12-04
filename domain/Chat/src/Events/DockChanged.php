<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\ClientUpdate;
use App\Scripts\Contracts\ScriptAvailable;

/**
 * A source was docked in a chat or undocked from it. Raised after the commit; both sides' pages read their
 * dock again, and nothing about the source travels with it.
 */
final readonly class DockChanged implements ChatEvent, ClientUpdate, ScriptAvailable
{
    use DefersUntilCommit;

    public function __construct(public string $inboxId) {}
}
