<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Http;

use Domain\Automation\Http\AutomationOffer;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(AutomationOffer::class)]
final class AutomationOfferTest extends EngineTestCase
{
    public function test_a_chat_offers_to_make_an_automation_of_words(): void
    {
        $writer = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$writer]);

        $this->get("/chats/{$chat->id}")->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('wordsOffers', 1)
            ->where('wordsOffers.0.component.owner', 'Automation')
            ->where('wordsOffers.0.component.path', 'components/chat/AutomationOffer')
            ->where('wordsOffers.0.place', "inbox:{$chat->id}")
            ->where('wordsOffers.0.panelHref', route('chats.automations', $chat->id))
            ->where('wordsOffers.0.actions', ['chat.send_message'])
            ->where('wordsOffers.0.speakers.0.value', $writer->actorId())
            ->etc());
    }
}
