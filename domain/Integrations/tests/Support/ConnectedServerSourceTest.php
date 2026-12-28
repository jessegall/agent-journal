<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Models\ChatAccount;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Models\RepositoryGrant;
use Domain\Integrations\Support\ConnectedServerSource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ConnectedServerSource::class)]
final class ConnectedServerSourceTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use PlaysGitServer;
    use SeedsAccounts;

    private Actor $ada;

    private Actor $agent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeSecrets();

        $this->ada = $this->actor();
        $this->agent = $this->agentActor();
    }

    public function test_an_agent_learns_of_the_servers_whose_account_is_on_in_its_chat_and_of_no_other(): void
    {
        $bob = $this->newActor();
        $account = $this->accountOnServer($this->ada);
        $sharedId = $this->chatOf($bob, $this->ada);

        $this->assertSame([self::SERVER], $this->serversIn($this->chatOf($this->ada)));
        $this->assertSame([], $this->serversIn($this->chatOf($bob)));
        $this->assertSame([], $this->serversIn($sharedId));

        $this->seedAsCommand(fn () => ChatAccount::create($account, $sharedId, ChatAccountAccess::Chosen));

        $this->assertSame([self::SERVER], $this->serversIn($sharedId));
    }

    public function test_an_agent_learns_of_the_server_of_an_account_lent_to_its_chat(): void
    {
        $bob = $this->newActor();
        $account = $this->accountOnServer($this->ada);
        $address = RepositoryAddress::on(self::SERVER, self::WRITABLE)->get();
        $chatId = $this->chatOf($bob);

        $this->seedAsCommand(static fn () => RepositoryGrant::create($account, $address, new Some($chatId)));
        $this->seedAsCommand(static fn () => ChatRepository::create($chatId, $bob->actorId(), $address));

        $this->assertSame([self::SERVER], $this->serversIn($chatId));
    }

    public function test_ten_repositories_given_to_every_chat_cost_a_chat_that_lists_nothing_as_little_as_one(): void
    {
        $bob = $this->newActor();
        $account = $this->accountOnServer($this->ada);
        $chatId = $this->chatOf($bob);

        $give = function (int $number) use ($account): void {
            $address = RepositoryAddress::on(self::SERVER, "team/part-{$number}")->get();

            $this->seedAsCommand(static fn () => RepositoryGrant::create($account, $address, new None()));
        };

        $lookUp = fn () => $this->assertSame([], $this->serversIn($chatId));

        $give(1);

        $queriesForOne = $this->queriesOn('chat_accounts', $lookUp);

        array_map($give, range(2, 10));

        $this->assertCount(count($queriesForOne), $this->queriesOn('chat_accounts', $lookUp));

        $listed = RepositoryAddress::on(self::SERVER, 'team/part-7')->get();

        $this->seedAsCommand(static fn () => ChatRepository::create($chatId, $bob->actorId(), $listed));

        $this->assertSame([self::SERVER], $this->serversIn($chatId));
    }

    /**
     * The servers the agent learns of in a turn for the chat.
     *
     * @return list<string>
     */
    private function serversIn(string $chatId): array
    {
        $subjects = [InboxSubject::of($chatId)];

        return $this->app->make(ConnectedServerSource::class)->serversFor($this->agent->actorId(), $subjects);
    }

    /**
     * The id of a chat of the users with the agent.
     */
    private function chatOf(Actor ...$users): string
    {
        return $this->domain(InboxesApi::class)->createFor($users[0], 'Work', [...$users, $this->agent])->id;
    }
}
