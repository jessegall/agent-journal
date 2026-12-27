<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Http;

use Domain\Chat\Enums\RecordCardStatus;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Profiles\Enums\AddressRequestStatus;
use Domain\Profiles\Http\AddressRequestCard;
use Domain\Profiles\Tests\Support\SeedsAddressRequests;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AddressRequestCard::class)]
final class AddressRequestCardTest extends EngineTestCase
{
    use SeedsAddressRequests;

    public function test_the_owner_allows_the_address_on_the_card_which_then_shows_the_decision(): void
    {
        Queue::fake([StartWithNotice::class]);

        $request = $this->requestedServer();

        $page = $this->get("/chats/{$this->chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items.0.card.label', __('profiles.address_request_card.label', ['profile' => 'Worker']))
            ->where('entries.items.0.card.title', '203.0.113.7:22')
            ->where('entries.items.0.card.status', RecordCardStatus::Waiting->value)
            ->where('entries.items.0.card.href', route('profiles.show', $this->profileId))
            ->where('entries.items.0.card.request.reason', $request->reason)
            ->where('dock.items.0.card.request.deny.label', __('profiles.address_request.deny')));

        $this->post($page->inertiaProps('entries.items.0.card.request.allow.href'))->assertSessionHasNoErrors();

        $this->assertSame(['203.0.113.7:22'], $this->openAddresses());

        $this->get("/chats/{$this->chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items.0.card.status', RecordCardStatus::Ended->value)
            ->where('entries.items.0.card.badge.label', AddressRequestStatus::Allowed->label())
            ->where('entries.items.0.card.request.allow', null)
            ->where('dock.items', []));
    }
}
