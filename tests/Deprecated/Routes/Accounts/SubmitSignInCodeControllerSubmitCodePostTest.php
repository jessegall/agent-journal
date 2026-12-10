<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Accounts;

use App\Deprecated\Accounts\Commands\CancelSignIn\CancelSignInCommand;
use App\Deprecated\Accounts\Commands\StartSignIn\StartSignInCommand;
use App\Deprecated\Accounts\Commands\SubmitSignInCode\SubmitSignInCodeCommand;
use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Http\Responses\PageActionResponder;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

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

    public function test_a_command_refusal_redirects_with_its_code_as_the_one_flash_and_its_error(): void
    {
        $this->journal->owner()->installProfiles()->setupsSetAside();
        $attempt = $this->journal->asOwner(new StartSignInCommand(DriverKey::fromString('claude'), SignInMethod::ProviderToken))->get()->id;
        $this->journal->asOwner(new CancelSignInCommand($attempt));

        $this->actingAs($this->journal->ownerUser())
            ->from(route('home'))
            ->post(route('accounts.submit-code', ['attempt' => $attempt]), ['code' => 'unused-code'])
            ->assertStatus(303)
            ->assertRedirect(route('home'))
            ->assertSessionHasErrors('command')
            ->assertInertiaFlash(CommandRefusal::CODE_FLASH_KEY, 'sign-in-refused')
            ->assertInertiaFlashMissing(PageActionResponder::NOTICE);

        $this->get(route('home'))->assertInertia(fn (AssertableInertia $page) => $page
            ->hasFlash(CommandRefusal::CODE_FLASH_KEY, 'sign-in-refused')
            ->missing('refusalCode')
            ->reloadOnly('viewer', fn (AssertableInertia $reload) => $reload
                ->missingFlash(CommandRefusal::CODE_FLASH_KEY)
                ->etc())
            ->etc());
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');
        $attemptId = strtolower((string) Str::ulid());

        return RouteCall::recorded('account-sign-in-code', ['01JPAGEREQUESTATTEMPT00000' => $attemptId])
            ->expects(SubmitSignInCodeCommand::class, ['attemptId' => $attemptId, 'code' => '123456'])
            ->hiddenFrom('Member');
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
