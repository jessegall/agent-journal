<?php

declare(strict_types=1);

namespace Tests\Commands\Connections;

use App\Connections\Integrations\Commands\DisconnectIntegration\DisconnectIntegrationCommand;
use App\Connections\Integrations\Commands\RetryIntegration\RetryIntegrationCommand;
use App\Models\Connections\IntegrationRevocation;
use Carbon\CarbonImmutable;
use Tests\Support\Connections\ArrangesOwnersConnects;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner brings a disconnected account's waiting cleanup forward to now.
 */
#[TestsCommand(RetryIntegrationCommand::class)]
final class RetryIntegrationTest extends TestCase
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

    public function test_a_waiting_cleanup_is_due_now(): void
    {
        $account = $this->ownersAccount();
        $this->journal->asOwner(new DisconnectIntegrationCommand($account->id, 1));
        IntegrationRevocation::query()->sole()->postpone('The provider did not answer.', CarbonImmutable::now());

        $this->journal->asOwner(new RetryIntegrationCommand($account->id));

        $this->assertFalse(IntegrationRevocation::query()->sole()->due_at->isFuture());
    }
}
