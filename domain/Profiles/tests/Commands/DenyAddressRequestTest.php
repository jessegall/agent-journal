<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Profiles\Commands\DenyAddressRequest\DenyAddressRequestCommand;
use Domain\Profiles\Enums\AddressRequestStatus;
use Domain\Profiles\Events\AddressRequestDecided;
use Domain\Profiles\Exceptions\AddressRequestRefused;
use Domain\Profiles\Tests\Support\SeedsAddressRequests;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DenyAddressRequestCommand::class)]
final class DenyAddressRequestTest extends EngineTestCase
{
    use SeedsAddressRequests;
    use SeedsAssignments;

    public function test_the_agent_gets_a_turn_and_reads_that_the_address_stays_closed(): void
    {
        Queue::fake([StartWithNotice::class]);

        $request = $this->requestedServer();

        $this->dispatch(new DenyAddressRequestCommand($request->id));

        Queue::assertPushed(StartWithNotice::class, fn (StartWithNotice $job): bool => $job->inboxId === $this->chatId);

        $this->assertStringContainsString(
            __('profiles.prompts.addresses_refused', ['addresses' => '203.0.113.7:22', 'profile' => 'Worker']),
            $this->toolRequestOf($this->agent)->context->getOrElse(''),
        );
    }

    public function test_a_refused_address_stays_closed(): void
    {
        Queue::fake([StartWithNotice::class]);

        $request = $this->requestedServer();

        $this->recordEvents();
        $this->dispatch(new DenyAddressRequestCommand($request->id));

        $this->assertSame([], $this->openAddresses());
        $this->assertSame(AddressRequestStatus::Refused, $request->fresh()?->status);

        $this->assertRaised(AddressRequestDecided::class);
    }

    public function test_an_agent_denies_nothing(): void
    {
        $request = $this->requestedServer();

        $this->expectException(AddressRequestRefused::class);

        $this->asActor($this->agent, fn () => $this->dispatch(new DenyAddressRequestCommand($request->id)));
    }
}
