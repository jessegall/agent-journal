<?php

declare(strict_types=1);

namespace Tests\Commands\Connections;

use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Connections\Integrations\Commands\ConfirmIntegration\ConfirmIntegrationCommand;
use App\Connections\Integrations\Commands\StartIntegration\StartIntegrationCommand;
use App\Models\Connections\ConnectAttempt;
use Tests\Support\Connections\ArrangesOwnersConnects;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner confirms only an attempt whose provider account was read; an attempt still waiting is refused.
 */
#[TestsCommand(ConfirmIntegrationCommand::class)]
final class ConfirmIntegrationTest extends TestCase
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

    public function test_an_attempt_not_waiting_for_confirmation_is_refused(): void
    {
        $this->journal->asOwner(new StartIntegrationCommand('gitlab', 'https://gitlab.com', '01jrequest0000000000000001'));

        $this->journal->assertRefused(
            IntegrationAttemptRefused::class,
            fn () => $this->journal->asOwner(new ConfirmIntegrationCommand(ConnectAttempt::query()->sole()->id)),
        );
    }
}
