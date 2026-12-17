<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Pages;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Commands\CreateAccount\CreateAccountCommand;
use App\Engine\Drivers\Accounts\Commands\FinishAccountLogin\FinishAccountLoginCommand;
use App\Engine\Drivers\Accounts\Commands\ShowAccountLoginChallenge\ShowAccountLoginChallengeCommand;
use App\Engine\Drivers\Accounts\Commands\StartAccountLogin\StartAccountLoginCommand;
use App\Engine\Drivers\Accounts\Commands\UpdateAccount\UpdateAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateAccountData;
use App\Engine\Drivers\Accounts\Data\LoginChallengeData;
use App\Engine\Drivers\Accounts\Data\StartAccountLoginData;
use App\Engine\Drivers\Accounts\Dto\DefaultAccountLabel;
use App\Engine\Drivers\Accounts\Resources\AccountLoginResource;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Actions\ReaderActionAddress;
use Domain\Core\Agents\Http\Pages\Setups\AccountsSetupPage;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use PhpOption\None;
use PhpOption\Some;

#[PageTest(AccountsSetupPage::class)]
final class AccountsSetupPageTest extends EngineTestCase
{
    /**
     * The folder.
     */
    private const string FOLDER = '01JAAAAAAAAAAAAAAAAAAAAAAA';

    /**
     * The device page.
     */
    private const string DEVICE_PAGE = 'https://auth.openai.com/codex/device';

    /**
     * The device code.
     */
    private const string DEVICE_CODE = 'FAKE-CODE1';

    public function test_the_step_offers_every_program_and_lists_the_connected_accounts(): void
    {
        config(['journal.accounts.root' => storage_path('framework/testing/accounts-'.uniqid())]);

        $user = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));

        $data = CreateAccountData::from([
            'provider' => new ClaudeAccountProvider(),
            'label' => 'Work',
            'secret' => 'a-setup-token',
        ]);

        $this->dispatch(new CreateAccountCommand(self::FOLDER, $data));

        $this->actingAs($user)->get('/setup/accounts')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Accounts')
            ->where('addAccount.providers.0.value', 'claude')
            ->where('addAccount.providers.1.value', 'codex')
            ->where('header.stage', 4)
            ->has('header.skip')
            ->where('layout.back.href', route('setup.connected').'?back=1')
            ->where('nextHref', route('setup.ready'))
            ->where('accountLogins', [])
            ->where('accounts.0.name', 'Work'));
    }

    public function test_each_tab_follows_the_sign_in_its_address_names(): void
    {
        Queue::fake();

        $user = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));
        $first = $this->startedBy($user);
        $second = $this->startedBy($user);
        $challenge = new LoginChallengeData(self::DEVICE_PAGE, new Some(self::DEVICE_CODE));

        $this->dispatch(new ShowAccountLoginChallengeCommand($first->id, $challenge));

        $this->actingAs($user)->get("/setup/accounts?login={$first->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('accountLogins', 1)
            ->where('accountLogins.0.challengeCode', self::DEVICE_CODE)
            ->where('accountLogins.0.challengeUrl', self::DEVICE_PAGE));

        $this->get("/setup/accounts?login={$second->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('accountLogins.0.id', $second->id)
            ->where('accountLogins.0.challengeCode', null));
    }

    public function test_the_account_a_followed_sign_in_connected_comes_with_its_name_and_rename_address(): void
    {
        Queue::fake();

        $user = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));
        $login = $this->startedBy($user);

        $this->actingAs($user)->get("/setup/accounts?login={$login->id}")
            ->assertInertia(fn (AssertableInertia $page) => $page->where('connectedAccounts', []));

        $this->dispatch(new FinishAccountLoginCommand($login->id, true, '', None::create()));

        $renameUrl = ReaderActionAddress::of(UpdateAccountCommand::class, $login->id);

        $this->get("/setup/accounts?login={$login->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('connectedAccounts.0.label', DefaultAccountLabel::baseOf(new CodexAccountProvider()))
            ->where('connectedAccounts.0.renameUrl', $renameUrl));
    }

    public function test_a_sign_in_of_somebody_else_is_not_followed(): void
    {
        Queue::fake();

        $user = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));
        $login = $this->startedBy($this->newActor());

        $this->actingAs($user)->get("/setup/accounts?login={$login->id}")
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
