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
 * The email step keeps the email beside the name and goes on to the password; one that is no email is refused.
 */
#[TestsRoute('POST', 'account-setup.email.save')]
final class SaveAccountEmailControllerEmailSavePostTest extends GuardedRouteEntryTestCase
{
    public function test_the_email_is_kept_beside_the_name(): void
    {
        $named = AccountDraftData::blank()->withName('Ada', 'Lovelace');

        $this->withSession([AccountDraftData::SESSION_KEY => $named->toArray()])
            ->post(route('account-setup.email.save'), ['email' => 'Ada@Example.test'])
            ->assertRedirect(route('account-setup.password'))
            ->assertSessionHas(AccountDraftData::SESSION_KEY, $named->withEmail('ada@example.test')->toArray());
    }

    public function test_an_address_that_is_no_email_is_refused(): void
    {
        $this->post(route('account-setup.email.save'), ['email' => 'ada@example'])->assertSessionHasErrors('email');
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        return RouteCall::as(Caller::Guest)->payload(['email' => 'ada@example.test']);
    }
}
