<?php

declare(strict_types=1);

namespace Tests\Commands\Connections;

use App\Connections\Integrations\Commands\StartIntegration\StartIntegrationCommand;
use App\Models\Connections\ConnectAttempt;
use Tests\Support\Connections\ArrangesOwnersConnects;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner starts a Connect once per request id and is given the address of its first browser step.
 */
#[TestsCommand(StartIntegrationCommand::class)]
final class StartIntegrationTest extends TestCase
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

    public function test_one_request_starts_one_attempt_and_gives_its_first_step(): void
    {
        $handoff = $this->journal->asOwner(new StartIntegrationCommand('gitlab', 'https://gitlab.com', '01jrequest0000000000000001'));
        $again = $this->journal->asOwner(new StartIntegrationCommand('gitlab', 'https://gitlab.com', '01jrequest0000000000000001'));

        $this->assertStringStartsWith(self::ORIGIN, $handoff);
        $this->assertStringStartsWith(self::ORIGIN, $again);
        $this->assertSame(1, ConnectAttempt::query()->count());
    }
}
