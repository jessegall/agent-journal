<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\ConnectGitServer\ConnectGitServerCommand;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Events\IntegrationAccountCreated;
use Domain\Integrations\Jobs\EraseAccountToken;
use Domain\Integrations\Tests\Support\PlaysGitServer;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ConnectGitServerCommand::class)]
final class ConnectGitServerTest extends EngineTestCase
{
    use PlaysGitServer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeSecrets();
    }

    public function test_an_account_goes_by_its_server_and_opens_only_the_repository_of_a_project_in_new_chats(): void
    {
        $this->recordEvents();

        $account = $this->accountOnServer($this->actor());

        $this->assertSame(self::SERVER, $account->displayName());
        $this->assertSame([self::SERVER], $account->keyHosts());
        $this->assertTrue($account->new_chats->is(ChatAccountAccess::Chosen));
        $this->assertTrue($account->readiness()->is(IntegrationReadiness::Connected));
        $this->assertTrue($account->givesGitAccess());
        $this->assertFalse($account->canClone());
        $this->assertRaised(IntegrationAccountCreated::class);
    }

    public function test_connecting_again_replaces_the_key_and_erases_the_old_one(): void
    {
        Bus::fake([EraseAccountToken::class]);

        $user = $this->actor();
        $first = $this->accountOnServer($user);
        $again = $this->accountOnServer($user, 'a-newer-key');

        $this->assertSame($first->id, $again->id);
        $this->assertFalse($again->secret_reference->isSameAs($first->secret_reference));

        Bus::assertDispatched(EraseAccountToken::class, 1);
    }

    public function test_another_user_of_the_same_server_gets_an_account_of_their_own(): void
    {
        $first = $this->accountOnServer($this->actor());
        $other = $this->accountOnServer($this->newActor());

        $this->assertNotSame($first->id, $other->id);
    }
}
