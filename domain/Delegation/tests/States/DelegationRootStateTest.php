<?php

declare(strict_types=1);

namespace Domain\Delegation\Tests\States;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Automation\AutomationDomain;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Delegation\Jobs\RequestChildStart;
use Domain\Delegation\States\DelegationRootState;
use Domain\Delegation\States\StartChildState;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(AutomationDomain::class)]
#[TestSubject(DelegationRootState::class)]
final class DelegationRootStateTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsProfiles;

    public function test_a_stale_request_pushes_no_state_and_does_not_wake_the_parent(): void
    {
        Queue::fake([DeliverNotice::class]);

        $owner = $this->actor();
        $parent = $this->agentActor();
        $home = $this->inboxWith($owner, $parent);
        $requestId = (string) Str::ulid();
        $request = new RequestChildStart($parent->actorId(), $home->id, $requestId, 1);
        $this->app->call([$request, 'handle']);

        $reader = $this->app->make(KnownFrameReader::class);
        $states = $reader->statesOf($parent);

        $this->assertTrue(array_any($states, static fn ($state): bool => $state instanceof DelegationRootState));
        $this->assertFalse(array_any($states, static fn ($state): bool => $state instanceof StartChildState));
        Queue::assertNotPushed(DeliverNotice::class);
    }
}
