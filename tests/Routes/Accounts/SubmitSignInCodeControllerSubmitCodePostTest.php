<?php

declare(strict_types=1);

namespace Tests\Routes\Accounts;

use App\Accounts\Commands\SubmitSignInCode\SubmitSignInCodeCommand;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner gives a waiting sign-in its code or secret; a refused answer keeps no trace of it in the session.
 */
#[TestsRoute('POST', 'accounts.submit-code')]
final class SubmitSignInCodeControllerSubmitCodePostTest extends GuardedRouteEntryTestCase
{
    public function test_a_refused_reply_flashes_no_code_into_the_session(): void
    {
        $this->journal->owner()->recordCommands();

        $tooLong = str_repeat('secret code with spaces ', 200);

        $this->journal->post(
            'accounts.submit-code',
            ['attempt' => strtolower((string) Str::ulid())],
            payload: ['code' => $tooLong],
        )
            ->assertSessionHasErrors('code')
            ->assertSessionMissing('_old_input.code');
        $this->journal->assertNothingDispatched();
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');
        $attemptId = strtolower((string) Str::ulid());

        return RouteCall::recorded('account-sign-in-code', ['01JPAGEREQUESTATTEMPT00000' => $attemptId])
            ->expects(SubmitSignInCodeCommand::class, ['attemptId' => $attemptId, 'code' => '123456'])
            ->hiddenFrom('Member');
    }
}
