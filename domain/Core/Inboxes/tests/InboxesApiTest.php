<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Contracts;
use Domain\Core\Inboxes\InboxesApi;

#[Tests(InboxesApi::class)]
final class InboxesApiTest extends EngineTestCase
{
    public function test_the_members_an_actor_shares_an_inbox_with_are_given_once_each(): void
    {
        $actor = $this->actor();
        $friend = $this->newActor();
        $stranger = $this->newActor();
        $inboxes = $this->domain(Contracts\InboxesApi::class);

        $inboxes->create('First', $actor, $friend);
        $inboxes->create('Second', $actor, $friend);
        $inboxes->create('Third', $stranger);

        $this->assertEqualsCanonicalizing(
            [$actor->actorId(), $friend->actorId()],
            $inboxes->sharedMemberIds($actor),
        );

        $this->assertSame([], $inboxes->sharedMemberIds($this->newActor()));
    }
}
