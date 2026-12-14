<?php

declare(strict_types=1);

namespace Domain\Projects\Listeners;

use App\Engine\Actors\ActorResolver;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatApi;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Projects\Docking\DockableProjectFolder;
use Domain\Projects\Events\ProjectCheckoutCreated;

/**
 * Docks an agent's new folder in every chat the agent is in, so the chat shows it being prepared.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class DockProjectCheckout
{
    public function __construct(private ChatApi $chat, private ActorResolver $actors, private InboxesApi $inboxes) {}

    /**
     * Offers the folder to the dock of each chat of its agent.
     */
    public function handle(ProjectCheckoutCreated $created): void
    {
        $dockable = new DockableProjectFolder($created->checkoutId);
        $agent = $this->actors->actorOf($created->actorId);

        foreach ($this->inboxes->forActor($agent) as $inbox) {
            $this->chat->dock($inbox->id, $dockable);
        }
    }
}
