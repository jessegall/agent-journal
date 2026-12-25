<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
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

        $this->startRunIn($this->chatOf($bob));
        $this->assertSame([], $this->servers());

        $this->startRunIn($this->chatOf($bob, $ada));
        $this->assertSame([self::SERVER], $this->servers());
    }

    public function test_an_agent_learns_of_the_server_of_an_account_lent_to_its_chat(): void
    {
        $bob = $this->newActor();
        $account = $this->accountOnServer($this->actor());
        $address = RepositoryAddress::on(self::SERVER, self::WRITABLE)->get();
        $chatId = $this->chatOf($bob);

        $this->seedAsCommand(static fn () => RepositoryGrant::create($account, $address, new Some($chatId)));
        $this->seedAsCommand(static fn () => ChatRepository::create($chatId, $bob->actorId(), $address));

        $this->startRunIn($chatId);
        $this->assertSame([self::SERVER], $this->servers());
    }

    public function test_an_agent_that_never_worked_learns_of_none(): void
    {
        $this->accountOnServer($this->actor());

        $this->assertSame([], $this->servers());
    }

    /**
     * The servers the agent learns of.
     *
     * @return list<string>
     */
    private function servers(): array
    {
        return $this->app->make(ConnectedServerSource::class)->serversFor($this->agent->actorId());
    }

    /**
     * The id of a chat of the users with the agent.
     */
    private function chatOf(Actor ...$users): string
    {
        return $this->domain(InboxesApi::class)->createFor($users[0], 'Work', [...$users, $this->agent])->id;
    }

    /**
     * Opens a run of the agent in the chat.
     */
    private function startRunIn(string $chatId): void
    {
        $this->dispatch(new CreateDriverRunCommand(
            $this->agent->actorId(),
            $chatId,
            DriverRun::hashOf("a-run-token-for-{$chatId}"),
            driver: StreamJsonDriver::class,
            workingFolder: None::create(),
        ));
    }
}
