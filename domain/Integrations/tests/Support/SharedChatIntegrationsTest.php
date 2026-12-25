<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Enums\IntegrationReach;
use Domain\Integrations\JournalLinks\SharedChatIntegrations;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(SharedChatIntegrations::class)]
final class SharedChatIntegrationsTest extends EngineTestCase
{
    use SeedsProposals;

    public function test_it_names_what_the_agents_of_the_chat_can_use_there_and_nothing_of_another_chat(): void
    {
        $account = $this->approvedIntegration(IntegrationReach::OneChat);
        $other = $this->domain(InboxesApi::class)->createFor($this->user, 'Garden', [$this->user, $this->agent]);
        $names = $this->app->make(SharedChatIntegrations::class);

        $this->assertSame([$account->service_name], $names->namesFor($this->chatId));
        $this->assertSame([], $names->namesFor($other->id));
    }

    public function test_it_leads_to_the_card_of_the_integrations_of_the_chat(): void
    {
        $chat = $this->domain(InboxesApi::class)->createFor($this->actor(), 'Garden', []);
        $settings = $this->app->make(SharedChatIntegrations::class)->settingsIn($chat->id);

        $this->assertSame(route('chats.integrations', $chat->id), $settings->get()->href->get());
    }
}
