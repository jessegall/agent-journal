<?php

declare(strict_types=1);

namespace Tests\Commands\Connections;

use App\Connections\Exceptions\GithubCliRefused;
use App\Connections\Integrations\Commands\ReconnectIntegration\ReconnectIntegrationCommand;
use App\Models\Connections\ConnectAttempt;
use Tests\Support\Connections\ArrangesOwnersConnects;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner connects an account again: a Connect bound to that provider account starts.
 */
#[TestsCommand(ReconnectIntegrationCommand::class)]
final class ReconnectIntegrationTest extends TestCase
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

    public function test_a_reconnect_starts_a_connect_bound_to_the_account(): void
    {
        $account = $this->ownersAccount();
        $account->requireReconnect('The provider no longer accepts this grant.');

        $handoff = $this->journal->asOwner(new ReconnectIntegrationCommand($account->id, '01jrequest0000000000000002'));

        $this->assertStringStartsWith(self::ORIGIN, $handoff);
        $this->assertSame($account->id, ConnectAttempt::query()->sole()->reconnect_account_id);
    }

    public function test_an_account_of_the_github_cli_is_refused_a_connect_through_the_provider(): void
    {
        $account = $this->ownersCliAccount();

        $this->expectExceptionObject(GithubCliRefused::reconnectThroughCli());

        $this->journal->asOwner(new ReconnectIntegrationCommand($account->id, '01jrequest0000000000000003'));
    }
}
