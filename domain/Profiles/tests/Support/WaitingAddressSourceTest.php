<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Support;

use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Profiles\Commands\DenyAddressRequest\DenyAddressRequestCommand;
use Domain\Profiles\Models\AddressRequest;
use Domain\Profiles\Support\WaitingAddressSource;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ReadsWaitingRecords;

#[TestSubject(WaitingAddressSource::class)]
final class WaitingAddressSourceTest extends EngineTestCase
{
    use ReadsWaitingRecords;
    use SeedsAddressRequests;

    public function test_a_request_waits_for_who_manages_the_profile_until_it_is_decided(): void
    {
        Queue::fake([StartWithNotice::class]);

        $request = $this->requestedServer();
        [$waiting] = $this->waitingFor($this->owner, AddressRequest::class);

        $this->assertSame('203.0.113.7:22', $waiting->title);
        $this->assertSame(route('profiles.show', $this->profileId), $waiting->address);
        $this->assertSame([], $this->waitingFor($this->newActor(), AddressRequest::class));
        $this->assertOnlyItsAskerFinds($this->owner, AddressRequest::class);

        $this->dispatch(new DenyAddressRequestCommand($request->id));

        $this->assertSame([], $this->waitingFor($this->owner, AddressRequest::class));
    }
}
