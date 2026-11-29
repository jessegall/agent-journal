<?php

declare(strict_types=1);

namespace Tests\Commands\Connections;

use App\Connections\Integrations\Commands\CancelIntegration\CancelIntegrationCommand;
use App\Connections\Integrations\Commands\StartIntegration\StartIntegrationCommand;
use App\Connections\Integrations\Enums\AttemptPhase;
use App\Models\Connections\ConnectAttempt;
use Tests\Support\Connections\ArrangesOwnersConnects;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner cancels a Connect: it ends cancelled, and cancelling again changes nothing.
 */
#[TestsCommand(CancelIntegrationCommand::class)]
final class CancelIntegrationTest extends TestCase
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

    public function test_a_cancelled_attempt_ends_cancelled_once(): void
    {
        $this->journal->asOwner(new StartIntegrationCommand('gitlab', 'https://gitlab.com', '01jrequest0000000000000001'));
        $attempt = ConnectAttempt::query()->sole();

        $this->journal->asOwner(new CancelIntegrationCommand($attempt->id));
        $this->journal->asOwner(new CancelIntegrationCommand($attempt->id));

        $this->assertSame(AttemptPhase::Cancelled, $attempt->fresh()?->phase);
    }
}
