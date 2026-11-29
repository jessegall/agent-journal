<?php

declare(strict_types=1);

namespace Tests\Commands\Connections;

use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Connections\Integrations\Commands\PassIntegrationHandoff\PassIntegrationHandoffCommand;
use Tests\Support\Connections\ArrangesOwnersConnects;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A browser spends a Connect's handoff code once and is sent to its owner's challenge with the attempt's cookie.
 */
#[TestsCommand(PassIntegrationHandoffCommand::class)]
final class PassIntegrationHandoffTest extends TestCase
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

    public function test_a_handoff_code_works_once_and_gives_the_attempt_s_cookie(): void
    {
        $code = $this->startConnect('01jrequest0000000000000001');

        $step = $this->passHandoff($code);

        $this->assertStringContainsString('/project-connections/integrations/challenge/', $step->challengeAddress);
        $this->assertTrue($step->cookie()->isHttpOnly());
        $this->journal->assertRefused(IntegrationAttemptRefused::class, fn () => $this->passHandoff($code));
    }
}
