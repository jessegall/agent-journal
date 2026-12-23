<?php

declare(strict_types=1);

namespace Domain\Chat\Automation;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ForRecord;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Contracts\PlaceAccess;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Override;

/**
 * The automations of a chat are seen by who may see the chat, and changed by who may write in it.
 */
#[ForRecord(Inbox::class)]
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class ChatPlaceAccess implements PlaceAccess
{
    public function __construct(
        private ChatPolicy $policy,
        private CurrentActor $current,
        private InboxesApi $inboxes,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function mayRead(Actor $actor, string $recordId): bool
    {
        return $this->inboxes->exists($recordId)
            && $this->current->actingAs($actor->actorId(), fn (): bool => $this->policy->view($recordId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function mayWrite(Actor $actor, string $recordId): bool
    {
        return $this->current->actingAs($actor->actorId(), fn (): bool => $this->policy->write($recordId));
    }
}
