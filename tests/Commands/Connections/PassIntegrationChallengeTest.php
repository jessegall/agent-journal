<?php

declare(strict_types=1);

namespace Tests\Commands\Connections;

use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Connections\Integrations\Commands\PassIntegrationChallenge\PassIntegrationChallengeCommand;
use Tests\Support\Connections\ArrangesOwnersConnects;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * Only the owner who started a Connect passes its challenge, and is sent on to the callback origin's continue step.
 */
#[TestsCommand(PassIntegrationChallengeCommand::class)]
final class PassIntegrationChallengeTest extends TestCase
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

    public function test_only_the_owner_who_started_it_passes_the_challenge(): void
    {
        $step = $this->passHandoff($this->startConnect('01jrequest0000000000000001'));
        $code = $this->codeOf($step->challengeAddress);
        $this->journal->user('Stranger');

        $this->journal->assertRefused(
            IntegrationAttemptRefused::class,
            fn () => $this->journal->runAs('Stranger', new PassIntegrationChallengeCommand($code)),
        );
        $this->assertStringStartsWith(self::ORIGIN.'/integrations/callback/continue/', $this->journal->asOwner(new PassIntegrationChallengeCommand($code)));
    }
}
