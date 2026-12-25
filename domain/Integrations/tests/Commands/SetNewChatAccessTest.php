<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Commands\SetNewChatAccess\SetNewChatAccessCommand;
use Domain\Integrations\Data\SetNewChatAccessData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Support\ChatAccountReader;
use Domain\Integrations\Tests\Support\SeedsChatAccounts;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(SetNewChatAccessCommand::class)]
final class SetNewChatAccessTest extends EngineTestCase
{
    use SeedsChatAccounts;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAda();
    }

    public function test_a_chat_that_starts_later_gets_it_and_the_chats_there_are_stay_what_they_are(): void
    {
        $before = $this->chatOf($this->ada);

        $this->setForNewChats(ChatAccountAccess::Chosen);

        $later = $this->chatOf($this->ada);

        $this->assertAccess(ChatAccountAccess::All, $before);
        $this->assertAccess(ChatAccountAccess::Chosen, $later);

        $this->domain(InboxesApi::class)->addMember($before, $this->bob->actorId());

        $this->assertAccess(ChatAccountAccess::Off, $before);
    }

    public function test_changing_it_twice_keeps_what_each_chat_got_at_its_start(): void
    {
        $first = $this->chatOf($this->ada);

        $this->setForNewChats(ChatAccountAccess::Chosen);

        $second = $this->chatOf($this->ada);

        $this->setForNewChats(ChatAccountAccess::Off);

        $this->assertAccess(ChatAccountAccess::All, $first);
        $this->assertAccess(ChatAccountAccess::Chosen, $second);
        $this->assertAccess(ChatAccountAccess::Off, $this->chatOf($this->ada));
    }

    /**
     * Sets what the account of Ada is in new chats.
     */
    private function setForNewChats(ChatAccountAccess $access): void
    {
        $this->dispatch(new SetNewChatAccessCommand($this->account->id, SetNewChatAccessData::new($access)));

        $this->account->refresh();
    }

    /**
     * Checks what the agents of the chat may do with the account of Ada.
     */
    private function assertAccess(ChatAccountAccess $expected, string $chatId): void
    {
        $this->assertSame($expected, $this->app->make(ChatAccountReader::class)->accessIn($chatId, $this->account));
    }
}
