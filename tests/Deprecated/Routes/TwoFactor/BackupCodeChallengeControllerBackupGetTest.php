<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\TwoFactor;

use App\Deprecated\Http\Pages\Login\BackupCodeChallengePage;
use Inertia\Testing\AssertableInertia;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * A sign-in waiting for its second code can take a backup code instead of the app code.
 */
#[TestsRoute('GET', 'two-factor.backup')]
final class BackupCodeChallengeControllerBackupGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_step_requests_a_backup_code(): void
    {
        $this->journal->user('Ada');

        $this->withSession(['login.id' => $this->journal->userCalled('Ada')->id])->get(route('two-factor.backup'))
            ->assertInertia(fn (AssertableInertia $page) => $page->component(BackupCodeChallengePage::COMPONENT)
                ->where('layout.title', 'Enter a backup code')
                ->where('switchLabel', 'Use the app instead')
                ->etc());
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->user('Ada');
        $this->withSession(['login.id' => $journal->userCalled('Ada')->id]);

        return RouteCall::as(Caller::Guest);
    }
}
