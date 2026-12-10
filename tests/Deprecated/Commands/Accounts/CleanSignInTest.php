<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Accounts;

use App\Deprecated\Accounts\Commands\CancelSignIn\CancelSignInCommand;
use App\Deprecated\Accounts\Commands\CleanSignIn\CleanSignInCommand;
use App\Deprecated\Accounts\Commands\StartSignIn\StartSignInCommand;
use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Accounts\Models\SignInAttempt;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Illuminate\Support\Facades\Queue;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Files\UsesTemporaryRootFolders;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The cleanup job clears a sign-in that ended once, and leaves one that still runs.
 */
#[TestsCommand(CleanSignInCommand::class)]
final class CleanSignInTest extends TestCase
{
    use RefreshHookDatabase;
    use UsesTemporaryRootFolders;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useTemporaryFolderFor(RootFolder::Accounts);
        $this->journal->owner();
        Queue::fake();
    }

    public function test_an_ended_sign_in_is_cleaned_once(): void
    {
        $attemptId = $this->start();
        $this->journal->asOwner(new CancelSignInCommand($attemptId));

        $this->clean($attemptId);
        $cleanedAt = SignInAttempt::query()->findOrFail($attemptId)->cleaned_at;
        $this->travel(1)->minutes();
        $this->clean($attemptId);

        $this->assertNotNull($cleanedAt);
        $this->assertEquals($cleanedAt, SignInAttempt::query()->findOrFail($attemptId)->cleaned_at);
    }

    public function test_a_sign_in_that_still_runs_is_left_alone(): void
    {
        $attemptId = $this->start();

        $this->clean($attemptId);

        $this->assertNull(SignInAttempt::query()->findOrFail($attemptId)->cleaned_at);
    }

    private function start(): string
    {
        $start = new StartSignInCommand(DriverKey::fromString('claude'), SignInMethod::ProviderToken);

        return $this->journal->asOwner($start)->get()->id;
    }

    private function clean(string $attemptId): void
    {
        $this->journal->asSystem(new CleanSignInCommand($attemptId), 'sign-in cleanup');
    }
}
