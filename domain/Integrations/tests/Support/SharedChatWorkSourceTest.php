<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Enums\IntegrationReach;
use Domain\Integrations\JournalLinks\SharedChatWorkSource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SharedChatWorkSource::class)]
final class SharedChatWorkSourceTest extends EngineTestCase
{
    use SeedsProposals;

    public function test_it_names_what_the_agents_of_the_chat_can_use_there_and_nothing_of_another_chat(): void
    {
        $account = $this->approvedIntegration(IntegrationReach::OneChat);
        $other = $this->domain(InboxesApi::class)->createFor($this->user, 'Garden', [$this->user, $this->agent]);
        $names = $this->app->make(SharedChatWorkSource::class);

        $this->assertSame([$account->service_name], $names->namesFor($this->chatId));
        $this->assertSame([], $names->namesFor($other->id));
    }
}
