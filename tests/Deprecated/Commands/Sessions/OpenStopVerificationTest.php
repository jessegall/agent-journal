<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sessions;

use App\Deprecated\Sessions\Commands\OpenStopVerification\OpenStopVerificationCommand;
use App\Deprecated\Sessions\Enums\StopVerificationStatus;
use App\Deprecated\Sessions\Models\StopVerification;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A stop of a session whose profile sets no stop conditions opens its check passed and certified at once, and opening
 * the same stop again finds the check it opened.
 */
#[TestsCommand(OpenStopVerificationCommand::class)]
final class OpenStopVerificationTest extends TestCase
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

        $verification = $this->journal->sessionCalled('Writer')->stopVerificationOf(self::STOP)->get();
        $this->assertSame(StopVerificationStatus::Passed, $verification->status);
        $this->assertTrue($verification->isCertified());
    }

    public function test_opening_the_same_stop_again_keeps_one_verification(): void
    {
        $this->journal->asOwner($this->openCommand());
        $this->journal->asOwner($this->openCommand());

        $this->assertSame(1, StopVerification::query()->withoutGlobalScopes()->count());
    }

    private function openCommand(): OpenStopVerificationCommand
    {
        $session = $this->journal->sessionCalled('Writer');

        return new OpenStopVerificationCommand($session->id, self::STOP);
    }
}
