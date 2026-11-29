<?php

declare(strict_types=1);

namespace Tests\Commands\Connections;

use App\Connections\Integrations\Commands\ContinueIntegration\ContinueIntegrationCommand;
use App\Connections\Integrations\Commands\StartIntegration\StartIntegrationCommand;
use App\Models\Connections\ConnectAttempt;
use Tests\Support\Connections\ArrangesOwnersConnects;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner goes on with a Connect and is given the address of its next browser step.
 */
#[TestsCommand(ContinueIntegrationCommand::class)]
final class ContinueIntegrationTest extends TestCase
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

    public function test_a_waiting_attempt_gives_its_next_step(): void
    {
        $this->ownersApplication();
        $this->journal->asOwner(new StartIntegrationCommand('gitlab', 'https://gitlab.com', '01jrequest0000000000000001'));

        $next = $this->journal->asOwner(new ContinueIntegrationCommand(ConnectAttempt::query()->sole()->id));

        $this->assertStringStartsWith(self::ORIGIN, $next);
    }
}
