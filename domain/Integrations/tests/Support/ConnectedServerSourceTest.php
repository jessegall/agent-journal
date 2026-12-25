<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Models\RepositoryGrant;
use Domain\Integrations\Support\ConnectedServerSource;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ConnectedServerSource::class)]
final class ConnectedServerSourceTest extends EngineTestCase
{
    use PlaysGitServer;
    use SeedsAccounts;

    private Actor $agent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeSecrets();

        $this->agent = $this->agentActor();
    }

    public function test_an_agent_learns_of_the_servers_of_the_users_in_its_chat_and_of_no_other(): void
    {
        $ada = $this->actor();
        $bob = $this->newActor();

        $this->accountOnServer($ada);

        $this->assertSame([], $this->serversIn($this->chatOf($bob)));
        $this->assertSame([self::SERVER], $this->serversIn($this->chatOf($bob, $ada)));
    }

    public function test_an_agent_learns_of_the_server_of_an_account_lent_to_its_chat(): void
    {
        $bob = $this->newActor();
        $account = $this->accountOnServer($this->actor());
        $address = RepositoryAddress::on(self::SERVER, self::WRITABLE)->get();
        $chatId = $this->chatOf($bob);

        $this->seedAsCommand(static fn () => RepositoryGrant::create($account, $address, new Some($chatId)));
        $this->seedAsCommand(static fn () => ChatRepository::create($chatId, $bob->actorId(), $address));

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
