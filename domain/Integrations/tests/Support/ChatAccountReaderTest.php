<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Actors\Dto\ActorOrigin;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\ChatAccount;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatAccountReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatAccountReader::class)]
final class ChatAccountReaderTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsIntegrations;
    use SeedsServices;

    private Actor $ada;

    private Actor $agent;

    private IntegrationAccount $account;

    /**
     * Ada has a GitHub account and an agent.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeSecrets();
        $this->fakeGithub();
        $this->setUpSeedsIntegrations();

        $this->ada = $this->actor();
        $this->agent = $this->agentActor();
        $this->account = IntegrationAccount::query()->findOrFail($this->connectedAccount($this->ada)->id);
    }

    public function test_an_account_of_github_is_on_in_a_chat_of_its_user_alone_until_somebody_joins(): void
    {
        $chatId = $this->chatOf($this->ada);

        $this->assertAccess(ChatAccountAccess::Chosen, $chatId);

        $this->domain(InboxesApi::class)->addMember($chatId, $this->newActor()->actorId());

        $this->assertAccess(ChatAccountAccess::Off, $chatId);
        $this->assertAccess(ChatAccountAccess::Off, $this->chatOf($this->newActor()));
    }

    public function test_what_a_user_set_counts_whoever_is_in_the_chat(): void
    {
        $alone = $this->chatOf($this->ada);
        $shared = $this->chatOf($this->ada, $this->newActor());

        $this->set($alone, ChatAccountAccess::Off);
        $this->set($shared, ChatAccountAccess::Chosen);

        $this->assertAccess(ChatAccountAccess::Off, $alone);
        $this->assertAccess(ChatAccountAccess::Chosen, $shared);
    }

    public function test_a_turn_gets_the_least_of_its_chats_and_nothing_without_one(): void
    {
        $wide = $this->chatOf($this->ada);
        $limited = $this->chatOf($this->ada);

        $this->set($wide, ChatAccountAccess::All);
        $this->set($limited, ChatAccountAccess::Chosen);

        $reader = $this->app->make(ChatAccountReader::class);

        $this->assertSame(ChatAccountAccess::All, $reader->leastIn([$wide], $this->account));
        $this->assertSame(ChatAccountAccess::Chosen, $reader->leastIn([$wide, $limited], $this->account));
        $this->assertSame(ChatAccountAccess::Off, $reader->leastIn([], $this->account));
    }

    public function test_another_integration_is_off_with_another_journal_until_its_user_turns_it_on(): void
    {
        $this->setUpSeedsServices();

        $guest = $this->newActor();
        $chatId = $this->chatOf($this->ada, $guest);
        $weather = $this->weatherAccount($this->ada);
        $accessOf = fn (): ChatAccountAccess => $this->app->make(ChatAccountReader::class)->accessIn($chatId, $weather);

        $this->assertSame(ChatAccountAccess::NeedsApproval, $accessOf());

        $origins = $this->mock(ActorOriginReader::class);
        $isGuest = static fn (string $id): bool => $id === $guest->actorId();

        $origins->shouldReceive('originsOf')->andReturnUsing(static fn (array $ids): array => array_fill_keys(
            array_filter($ids, $isGuest),
            new ActorOrigin('Supplier', isAgent: false),
        ));

        $this->assertSame(ChatAccountAccess::Off, $accessOf());

        $this->seedAsCommand(static fn () => ChatAccount::create($weather, $chatId, ChatAccountAccess::AtOnce));

        $this->assertSame(ChatAccountAccess::AtOnce, $accessOf());
    }

    public function test_an_account_of_github_cannot_be_set_to_what_is_for_other_integrations(): void
    {
        $chatId = $this->chatOf($this->ada);

        $this->assertThrows(
            fn () => $this->set($chatId, ChatAccountAccess::AtOnce),
            IntegrationAccountRefused::class,
        );
    }

    /**
     * The id of a chat of the first user, with the others and the agent.
     */
    private function chatOf(Actor ...$users): string
    {
        return $this->domain(InboxesApi::class)->createFor($users[0], 'Talk', [...$users, $this->agent])->id;
    }

    /**
     * Sets the account in the chat.
     */
    private function set(string $chatId, ChatAccountAccess $access): void
    {
        $this->seedAsCommand(fn () => ChatAccount::create($this->account, $chatId, $access));
    }

    /**
     * Checks what the agents of the chat may do with the account.
     */
    private function assertAccess(ChatAccountAccess $expected, string $chatId): void
    {
        $this->assertSame($expected, $this->app->make(ChatAccountReader::class)->accessIn($chatId, $this->account));
    }
}
