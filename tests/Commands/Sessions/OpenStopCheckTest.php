<?php

declare(strict_types=1);

namespace Tests\Commands\Sessions;

use App\Resolvers\Sessions\StopCheckResolver;
use App\Sessions\Commands\OpenStopCheck\OpenStopCheckCommand;
use App\Sessions\Dtos\StopIdentity;
use App\Sessions\Enums\StopCheckStatus;
use App\Sessions\Models\StopCheck;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A stop of a session whose profile sets no stop conditions opens its check passed and certified at once, and opening
 * the same stop again finds the check it opened.
 */
#[TestsCommand(OpenStopCheckCommand::class)]
final class OpenStopCheckTest extends TestCase
{
    use RefreshHookDatabase;

    private const string STOP = 'stop-1';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->idleAgent('Writer')->startSession('Writer', 'Writer');
    }

    public function test_a_stop_with_no_conditions_passes_and_is_certified_as_it_opens(): void
    {
        $this->journal->asOwner($this->openCommand());

        $check = StopCheckResolver::forStop($this->stop())->one()->resolve();
        $this->assertSame(StopCheckStatus::Passed, $check->status);
        $this->assertTrue($check->isCertified());
    }

    public function test_opening_the_same_stop_again_keeps_one_check(): void
    {
        $this->journal->asOwner($this->openCommand());
        $this->journal->asOwner($this->openCommand());

        $this->assertSame(1, StopCheck::query()->withoutGlobalScopes()->count());
    }

    private function openCommand(): OpenStopCheckCommand
    {
        $session = $this->journal->sessionCalled('Writer');

        return new OpenStopCheckCommand($session->agent_id, $session->id, self::STOP);
    }

    private function stop(): StopIdentity
    {
        $session = $this->journal->sessionCalled('Writer');

        return new StopIdentity($session->agent_id, $session->id, self::STOP);
    }
}
