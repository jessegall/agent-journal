<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\AccountSetup;

use App\Deprecated\Access\Commands\CreateFirstAccount\CreateFirstAccountCommand;
use App\Deprecated\Http\Data\AccountDraftData;
use App\Deprecated\Support\Data\RecordIdentity;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * Create account makes the first account from the name and email kept and the password sent; a password too easy to
 * guess and a browser that lost its name are turned away before anything is made.
 */
#[TestsRoute('POST', 'account-setup.create')]
final class CreateFirstAccountControllerCreatePostTest extends GuardedRouteEntryTestCase
{
    private const string PASSWORD = 'Engine-Notes-1843';

    public function test_a_password_too_easy_to_guess_is_refused_and_nothing_is_made(): void
    {
        $this->journal->recordCommands();

        $this->withSession([AccountDraftData::SESSION_KEY => $this->draft()->toArray()])
            ->post(route('account-setup.create'), ['password' => 'lovelace'])
            ->assertSessionHasErrors('password');

        $this->journal->assertNothingDispatched();
    }

    public function test_a_browser_without_the_name_starts_at_the_name_step(): void
    {
        $this->journal->recordCommands();

        $this->post(route('account-setup.create'), ['password' => self::PASSWORD])
            ->assertRedirect(route('account-setup.name'));

        $this->journal->assertNothingDispatched();
    }

    private function draft(): AccountDraftData
    {
        return AccountDraftData::blank()->withName('Ada', 'Lovelace')->withEmail('ada@example.test');
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $this->withSession([AccountDraftData::SESSION_KEY => $this->draft()->toArray()]);

        return RouteCall::as(Caller::Guest)
            ->payload(['password' => self::PASSWORD])
            ->reply(CreateFirstAccountCommand::class, new RecordIdentity('access.user', '01J00000000000000000000000'))
            ->expects(CreateFirstAccountCommand::class, [
                'name' => 'Ada Lovelace',
                'email' => 'ada@example.test',
                'password' => self::PASSWORD,
            ]);
    }
}
