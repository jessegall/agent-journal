<?php

declare(strict_types=1);

namespace Tests\Commands\Connections;

use App\Connections\Integrations\Commands\DisconnectIntegration\DisconnectIntegrationCommand;
use App\Connections\Integrations\Enums\IntegrationAccountStatus;
use App\Connections\Integrations\IntegrationSecrets;
use App\Models\Connections\IntegrationRevocation;
use Tests\Support\Connections\ArrangesOwnersConnects;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner disconnects an account: new uses stop at once, its cleanup is queued, and a repeat answers where it stands.
 */
#[TestsCommand(DisconnectIntegrationCommand::class)]
final class DisconnectIntegrationTest extends TestCase
{
    use ArrangesOwnersConnects;
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->arrangeConnects();
    }

    protected function tearDown(): void
    {
        $this->forgetConnects();

        parent::tearDown();
    }

    public function test_a_disconnect_fences_the_account_and_queues_its_cleanup_once(): void
    {
        $account = $this->ownersAccount();

        $first = $this->journal->asOwner(new DisconnectIntegrationCommand($account->id, 1));
        $again = $this->journal->asOwner(new DisconnectIntegrationCommand($account->id, 1));

        $this->assertSame([IntegrationAccountStatus::Disconnecting, IntegrationAccountStatus::Disconnecting], [$first, $again]);
        $this->assertSame(1, IntegrationRevocation::query()->count());
    }

    public function test_an_account_of_the_github_cli_is_let_go_at_once_and_never_revoked(): void
    {
        $account = $this->ownersCliAccount();

        $this->journal->asOwner(new DisconnectIntegrationCommand($account->id, 1));

        $this->assertSame(
            [0, false],
            [IntegrationRevocation::query()->count(), $this->app->make(IntegrationSecrets::class)->has('grant-cli')],
        );
    }
}
