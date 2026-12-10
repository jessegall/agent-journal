<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\AccountSetup;

use App\Deprecated\Http\Data\AccountDraftData;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The name step keeps the name in the session and goes on to the email; a blank first name is refused under its field.
 */
#[TestsRoute('POST', 'account-setup.name.save')]
final class SaveAccountNameControllerNameSavePostTest extends GuardedRouteEntryTestCase
{
    public function test_the_name_is_kept_and_the_email_step_follows(): void
    {
        $this->post(route('account-setup.name.save'), ['firstName' => 'Ada', 'lastName' => 'Lovelace'])
            ->assertRedirect(route('account-setup.email'))
            ->assertSessionHas(AccountDraftData::SESSION_KEY, $this->named()->toArray());
    }

    public function test_a_blank_first_name_is_refused(): void
    {
        $this->post(route('account-setup.name.save'), ['firstName' => '', 'lastName' => 'Lovelace'])
            ->assertSessionHasErrors('firstName');
    }

    private function named(): AccountDraftData
    {
        return AccountDraftData::blank()->withName('Ada', 'Lovelace');
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        return RouteCall::as(Caller::Guest)->payload(['firstName' => 'Ada', 'lastName' => 'Lovelace']);
    }
}
