<?php

declare(strict_types=1);

namespace Tests\Engine\Actors;

use App\Engine\Actors\AllowedSenderFilter;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AllowedSenderFilter::class)]
final class AllowedSenderFilterTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_sender_access_is_decided_for_a_batch(): void
    {
        $filter = $this->app->make(AllowedSenderFilter::class);
        $user = $this->actor();
        $agent = $this->agentActor();
        $colleague = $this->agentActor();
        $owner = $this->actingOwner();
        $stranger = $this->actor();
        $missing = '01J00000000000000000000000';
        $senders = [$user->actorId(), $colleague->actorId(), $owner->actorId(), $stranger->actorId(), $missing];

        $allowed = $filter->allowedOf($senders, $agent->actorId());

        $this->assertContains($user->actorId(), $allowed);
        $this->assertContains($colleague->actorId(), $allowed);
        $this->assertContains($owner->actorId(), $allowed);
        $this->assertContains($missing, $allowed);
        $this->assertNotContains($stranger->actorId(), $allowed);
        $this->assertEqualsCanonicalizing($senders, $filter->allowedOf($senders, $user->actorId()));
    }
}
