<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\RemoveInboxMembers;

use App\Actors\ActorReference;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Inboxes\InboxCommand;
use App\Inboxes\InboxTarget;
use App\Inboxes\Policies\InboxPolicy;
use App\Inboxes\ReadsInboxTarget;

/**
 * Detaches each of the actors from the inbox, in one write.
 *
 * @extends InboxCommand<null>
 */
#[Authorize(InboxPolicy::class, AccessType::Edit)]
final readonly class RemoveInboxMembersCommand extends InboxCommand implements InboxTarget
{
    use ReadsInboxTarget;

    /**
     * @param  list<ActorReference>  $actors
     */
    public function __construct(public string $inboxId, public array $actors) {}
}
