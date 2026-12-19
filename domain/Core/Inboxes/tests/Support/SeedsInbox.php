<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Resources\InboxResource;

/**
 * Makes an inbox for a test, with the members it names.
 */
trait SeedsInbox
{
    /**
     * A new inbox with the actors as its members.
     */
    protected function inboxWith(Actor ...$members): InboxResource
    {
        return $this->domain(InboxesApi::class)->create(label: 'Team', members: $members);
    }
}
