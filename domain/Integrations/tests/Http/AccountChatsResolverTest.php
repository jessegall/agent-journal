<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Http\Resolvers\AccountChatsResolver;
use Domain\Integrations\Models\ChatAccount;
use Domain\Integrations\Tests\Support\SeedsChatAccounts;
use Inertia\Testing\AssertableInertia;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(AccountChatsResolver::class)]
final class AccountChatsResolverTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsChatAccounts;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAda();
    }

    public function test_a_choice_counts_only_in_a_chat_its_user_may_write_in(): void
    {
        $this->chooseIn($this->chatOf($this->ada));
        $this->chooseIn($this->chatOf($this->ada));
        $this->chooseIn($this->chatOf($this->bob));

        $this->asActor($this->ada, fn () => $this->get(route('integrations.show', $this->account->id)))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('chats.count', 2)
                ->has('chats.lines', 2));
    }

    #[TestWith(['chat_accounts'])]
    #[TestWith(['integration_accounts'])]
    #[TestWith(['inboxes'])]
    public function test_the_page_asks_as_much_for_many_chats_as_for_one(string $table): void
    {
        $this->chooseIn($this->chatOf($this->ada));

        $ofOne = $this->pageQueriesOn($table);

        foreach (range(1, 3) as $_) {
            $this->chooseIn($this->chatOf($this->ada));
        }

        $this->assertSameSize($ofOne, $this->pageQueriesOn($table));
    }

    /**
     * What the page of the account asks of the table, in a request that finds nothing kept by the one before it.
     *
     * @return list<string>
     */
    private function pageQueriesOn(string $table): array
    {
        $this->app->forgetScopedInstances();

        $address = route('integrations.show', $this->account->id);

        return $this->queriesOn($table, fn (): mixed => $this->asActor(
            $this->ada,
            fn () => $this->get($address)->assertOk(),
        ));
    }

    /**
     * Has the user of the account choose repositories for it in the chat.
     */
    private function chooseIn(string $chatId): void
    {
        $this->seedAsCommand(fn () => ChatAccount::create($this->account, $chatId, ChatAccountAccess::Chosen));
    }
}
