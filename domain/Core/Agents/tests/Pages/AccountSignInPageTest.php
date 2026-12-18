<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Pages;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Commands\ShowAccountLoginChallenge\ShowAccountLoginChallengeCommand;
use App\Engine\Drivers\Accounts\Commands\StartAccountLogin\StartAccountLoginCommand;
use App\Engine\Drivers\Accounts\Data\LoginChallengeData;
use App\Engine\Drivers\Accounts\Data\StartAccountLoginData;
use App\Engine\Drivers\Accounts\Resources\AccountLoginResource;
use App\Engine\Options\None;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Http\Pages\AccountSignInPage;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;

#[PageTest(AccountSignInPage::class)]
final class AccountSignInPageTest extends EngineTestCase
{
    /**
     * The page a device sign-in sends the person to.
     */
    private const string SIGN_IN_PAGE = 'https://auth.openai.com/codex/device';

    public function test_the_tab_waits_for_the_sign_in_address_of_the_sign_in_it_names(): void
    {
        Queue::fake();

        $actor = $this->actor();
        $login = $this->startedBy($actor);

        $this->get("/accounts/sign-in?login={$login->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('login/AccountSignIn')
            ->where('accountLogins.0.challengeUrl', null)
            ->where('openingText', __('agents.pages.account_sign_in.opening_text')));

        $challenge = new LoginChallengeData(self::SIGN_IN_PAGE, None::create());

        $this->dispatch(new ShowAccountLoginChallengeCommand($login->id, $challenge));

        $this->get("/accounts/sign-in?login={$login->id}")
            ->assertInertia(fn (AssertableInertia $page) => $page->where('accountLogins.0.challengeUrl', self::SIGN_IN_PAGE));
    }

    public function test_a_sign_in_of_somebody_else_is_not_shown(): void
    {
        Queue::fake();

        $login = $this->startedBy($this->newActor());

        $this->actor();

        $this->get("/accounts/sign-in?login={$login->id}")
            ->assertInertia(fn (AssertableInertia $page) => $page->where('accountLogins', []));
    }

    /**
     * A sign-in to Codex the actor started.
     */
    private function startedBy(Actor $actor): AccountLoginResource
    {
        $data = StartAccountLoginData::from(['provider' => new CodexAccountProvider()]);

        return $this->asActor($actor, fn () => $this->dispatch(new StartAccountLoginCommand($data)));
    }
}
