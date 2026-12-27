<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Http\ChatPageAddress;
use Domain\Integrations\JournalLinks\SharedChatWorkSource;
use Domain\Integrations\Tests\Support\SeedsProposals;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatPageAddress::class)]
final class ChatPageAddressTest extends EngineTestCase
{
    use SeedsProposals;

    public function test_it_leads_to_the_card_of_the_integrations_of_the_chat(): void
    {
        $chat = $this->domain(InboxesApi::class)->createFor($this->actor(), 'Garden', []);
        $settings = $this->app->make(SharedChatWorkSource::class)->settingsIn($chat->id);

        $this->assertSame(route('chats.integrations', $chat->id), $settings->get()->href->get());
    }
}
