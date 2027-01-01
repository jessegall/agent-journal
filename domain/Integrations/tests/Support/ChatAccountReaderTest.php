<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Actors\Dto\ActorOrigin;
use App\Engine\Domains\QueryLimit;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\ChatAccount;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatAccountReader;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatAccountReader::class)]
final class ChatAccountReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;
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

    public function test_ten_accounts_in_a_chat_are_read_with_as_many_queries_as_one(): void
    {
        $chatId = $this->chatOf($this->ada);
        $reader = $this->domain(ChatAccountReader::class);

        $one = $this->questionsOf(fn (): array => $reader->accessesIn($chatId, new Collection([$this->account])));

        $others = array_map(fn (): string => $this->connectedAccount($this->ada)->id, range(1, 9));
        $accounts = IntegrationAccount::query()->whereKey([$this->account->id, ...$others])->get();
        $accesses = [];

        // The ten are read in a request of their own, which keeps nothing of the first.
        $this->app->forgetScopedInstances();

        $reader = $this->domain(ChatAccountReader::class);

        $ten = $this->questionsOf(function () use ($reader, $chatId, $accounts, &$accesses): void {
            $accesses = $reader->accessesIn($chatId, $accounts);
        });

        $this->assertCount(10, $accesses);
        $this->assertCount(count($one), $ten);
    }

    public function test_the_accounts_of_several_owners_count_by_what_each_may_do_in_the_chat(): void
    {
        $bob = $this->newActor();
        $carol = $this->newActor();
        $bobs = IntegrationAccount::query()->findOrFail($this->connectedAccount($bob)->id);
        $carols = IntegrationAccount::query()->findOrFail($this->connectedAccount($carol)->id);
        $chatId = $this->chatOf($this->ada, $bob);

        $this->set($chatId, ChatAccountAccess::Chosen);
        $this->seedAsCommand(fn () => ChatAccount::create($carols, $chatId, ChatAccountAccess::All));

        $accounts = new Collection([$this->account, $bobs, $carols]);
        $accesses = $this->domain(ChatAccountReader::class)->accessesIn($chatId, $accounts);

        // Ada takes part and chose it, Bob chose nothing and is not alone there, Carol chose it but takes no part.
        $this->assertSame(ChatAccountAccess::Chosen, $accesses[$this->account->id]);
        $this->assertSame(ChatAccountAccess::Off, $accesses[$bobs->id]);
        $this->assertSame(ChatAccountAccess::Off, $accesses[$carols->id]);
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

    public function test_a_user_with_more_chats_than_one_query_gives_still_has_each_of_them_counted(): void
    {
        $this->setUpSeedsServices();

        $this->fillWithChats(QueryLimit::RECORD_LIMIT + 1);

        $weather = $this->weatherAccount($this->ada);
        $reader = $this->app->make(ChatAccountReader::class);

        foreach ([$this->account, $weather] as $account) {
            $followingIds = $reader->followingIds($account);

            $this->assertCount(QueryLimit::RECORD_LIMIT + 1, $followingIds);

            $this->seedAsCommand(static fn () => ChatAccount::create($account, $followingIds[0], ChatAccountAccess::Off));

            $this->assertCount(QueryLimit::RECORD_LIMIT, $reader->followingIds($account));
            $this->assertEmpty($reader->olderAccesses($account->id));
        }
    }

    /**
     * Gives Ada so many chats with nobody else in them.
     */
    #[WritesRecords('more chats than a command makes in the time of a test')]
    private function fillWithChats(int $count): void
    {
        $chats = array_map(fn (int $number): array => [
            'id' => strtolower((string) Str::ulid()),
            'label' => "Talk {$number}",
            'owner_actor_id' => $this->ada->actorId(),
            'created_at' => now(),
            'updated_at' => now(),
        ], range(1, $count));

        $members = array_map(fn (array $chat): array => [
            'id' => strtolower((string) Str::ulid()),
            'inbox_id' => $chat['id'],
            'actor_id' => $this->ada->actorId(),
            'created_at' => now(),
        ], $chats);

        DB::table('inboxes')->insert($chats);
        DB::table('inbox_members')->insert($members);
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
