<?php

declare(strict_types=1);

namespace Tests\Commands\Connections;

use App\Connections\Integrations\Commands\DisconnectIntegration\DisconnectIntegrationCommand;
use App\Connections\Integrations\Enums\IntegrationAccountStatus;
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
}
