<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Profiles\Commands\AllowAddressRequest\AllowAddressRequestCommand;
use Domain\Profiles\Enums\AddressRequestStatus;
use Domain\Profiles\Events\AddressRequestDecided;
use Domain\Profiles\Events\ProfileAddressesOpened;
use Domain\Profiles\Exceptions\AddressRequestRefused;
use Domain\Profiles\Tests\Support\SeedsAddressRequests;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(AllowAddressRequestCommand::class)]
final class AllowAddressRequestTest extends EngineTestCase
{
    use SeedsAddressRequests;
    use SeedsAssignments;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([StartWithNotice::class]);
    }

    public function test_the_owner_opens_the_address_beside_those_the_profile_has(): void
    {
        $request = $this->requestedServer();

        $this->recordEvents();
        $this->dispatch(new AllowAddressRequestCommand($request->id));

        $this->assertSame(['203.0.113.7:22'], $this->openAddresses());
        $this->assertSame(AddressRequestStatus::Allowed, $request->fresh()?->status);

        $this->assertRaised(ProfileAddressesOpened::class);
        $this->assertRaised(AddressRequestDecided::class);
    }

    public function test_every_agent_that_requested_it_gets_a_turn_and_reads_that_it_is_open(): void
    {
        $request = $this->requestedServer();
        $other = $this->agentActor();
        $secondChatId = $this->chatWith($other);

        $this->sendAccessAs($other, $secondChatId, ['addresses' => [self::SERVER]])->assertHasNoErrors();
        $this->dispatch(new AllowAddressRequestCommand($request->id));

        $line = __('profiles.prompts.addresses_allowed', ['addresses' => '203.0.113.7:22', 'profile' => 'Worker']);

        foreach ([$this->chatId => $this->agent, $secondChatId => $other] as $chatId => $agent) {
            Queue::assertPushed(
                StartWithNotice::class,
                static fn (StartWithNotice $job): bool => $job->inboxId === $chatId,
            );

            $this->assertStringContainsString($line, $this->toolRequestOf($agent)->context->getOrElse(''));
        }
    }

    public function test_an_agent_allows_neither_its_own_request_nor_that_of_another(): void
    {
        $request = $this->requestedServer();

        foreach ([$this->agent, $this->agentActor()] as $agent) {
            $this->assertNotAllowedBy($agent, $request->id);
        }

        $this->assertSame([], $this->openAddresses());
    }

    public function test_a_user_who_neither_owns_the_journal_nor_made_the_profile_does_not_allow_it(): void
    {
        $request = $this->requestedServer();

        $this->assertNotAllowedBy($this->newActor(), $request->id);

        $this->assertSame([], $this->openAddresses());
    }

    public function test_a_decided_request_is_not_decided_again(): void
    {
        $request = $this->requestedServer();

        $this->dispatch(new AllowAddressRequestCommand($request->id));

        $this->assertNotAllowedBy($this->owner, $request->id);
    }

    /**
     * Expects the actor to be refused.
     */
    private function assertNotAllowedBy(Actor $actor, string $requestId): void
    {
        try {
            $this->asActor($actor, fn () => $this->dispatch(new AllowAddressRequestCommand($requestId)));
        } catch (AddressRequestRefused) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('The request was allowed.');
    }
}
