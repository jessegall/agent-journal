<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\OpenMemberInbox;

use App\Actors\ActorReference;
use App\Inboxes\InboxCommand;
use App\Support\Data\RecordIdentity;

/**
 * Opens the inbox these members reach together, making it when there is none; only opening an inbox and giving an
 * actor its own inbox run it.
 *
 * @extends InboxCommand<RecordIdentity>
 */
final readonly class OpenMemberInboxCommand extends InboxCommand
{
    /**
     * @param  list<ActorReference>  $members
     */
    public function __construct(public array $members, public string|null $title = null) {}
}
