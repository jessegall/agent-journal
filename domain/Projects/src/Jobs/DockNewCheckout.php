<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Actors\ActorResolver;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatApi;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Projects\Docking\DockableProjectFolder;

/**
 * Offers a new checkout's folder to the dock of each chat of its agent.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class DockNewCheckout implements Job
{
    public function __construct(public string $checkoutId, public string $actorId) {}

    /**
     * Offers the folder in each chat of the agent.
     */
    public function handle(ChatApi $chat, ActorResolver $actors, InboxesApi $inboxes): void
    {
        $dockable = new DockableProjectFolder($this->checkoutId);
        $agent = $actors->actorOf($this->actorId);

        foreach ($inboxes->forActor($agent) as $inbox) {
            $chat->dock($inbox->id, $dockable);
        }
    }
}
