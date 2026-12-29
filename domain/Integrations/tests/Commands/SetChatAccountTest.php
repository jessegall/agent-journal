<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Git\RepositoryAddress;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Commands\SetChatAccount\SetChatAccountCommand;
use Domain\Integrations\Data\SetChatAccountData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Support\ChatAccountReader;
use Domain\Integrations\Tests\Support\SeedsChatAccounts;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SetChatAccountCommand::class)]
final class SetChatAccountTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsChatAccounts;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAda();
    }

    public function test_each_user_who_may_write_sets_their_own_account_in_a_chat(): void
    {
        $chatId = $this->chatOf($this->bob, $this->ada);

        $this->setIn($chatId, ChatAccountAccess::All);
        $this->assertAccess(ChatAccountAccess::All, $chatId);

        $this->setIn($chatId, ChatAccountAccess::Off);
        $this->assertAccess(ChatAccountAccess::Off, $chatId);
    }

    public function test_no_agent_sets_an_account_and_no_user_one_in_a_chat_they_are_not_in(): void
    {
        $chatId = $this->chatOf($this->ada, $this->bob);
        $command = new SetChatAccountCommand($this->account->id, SetChatAccountData::new($chatId, ChatAccountAccess::All));
        $agent = $this->agentActor();

        $this->assertThrows(
            fn () => $this->asActor($agent, fn () => $this->dispatch($command)),
            RuntimeException::class,
        );

        $this->assertThrows(
            fn () => $this->setIn($this->chatOf($this->bob), ChatAccountAccess::All),
            IntegrationAccountRefused::class,
        );

        $this->assertAccess(ChatAccountAccess::Off, $chatId);

        $this->asActor($this->bob, fn () => $this->dispatch($command));

        $this->assertAccess(ChatAccountAccess::All, $chatId);
    }

    public function test_an_account_counts_in_a_chat_only_while_its_user_may_write_there(): void
    {
        $chatId = $this->chatOf($this->bob, $this->ada);

        $this->setIn($chatId, ChatAccountAccess::All);
        $this->domain(InboxesApi::class)->removeMember($chatId, $this->ada->actorId());

        $this->assertAccess(ChatAccountAccess::Off, $chatId);
    }

    public function test_choosing_the_list_in_a_chat_of_somebody_else_opens_what_stands_on_it_then_and_nothing_later(): void
    {
        $chatId = $this->chatOf($this->bob, $this->ada);

        $this->listAsBob($chatId, 'acme/shop');
        $this->setIn($chatId, ChatAccountAccess::Chosen);
        $this->listAsBob($chatId, 'acme/secret');

        $this->assertTrue($this->opens($chatId, 'acme/shop'));
        $this->assertFalse($this->opens($chatId, 'acme/secret'));
    }

    /**
     * Puts the repository on the list of the chat for Bob, as giving a project does.
     */
    private function listAsBob(string $chatId, string $repository): void
    {
        $address = RepositoryAddress::on('github.com', $repository)->get();

        $this->seedAsCommand(fn () => ChatRepository::create($chatId, $this->bob->actorId(), $address));
    }

    /**
     * Whether the agents of the chat reach the repository with the account of Ada.
     */
    private function opens(string $chatId, string $repository): bool
    {
        $address = RepositoryAddress::on('github.com', $repository)->get();

        return $this->app->make(ChatAccountReader::class)->opensIn([$chatId], $this->account, $address);
    }

    /**
     * Checks what the agents of the chat may do with the account of Ada.
     */
    private function assertAccess(ChatAccountAccess $expected, string $chatId): void
    {
        $this->assertSame($expected, $this->app->make(ChatAccountReader::class)->accessIn($chatId, $this->account));
    }
}
