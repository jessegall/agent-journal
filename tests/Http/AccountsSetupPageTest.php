<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Drivers\Accounts\Commands\CreateAccount\CreateAccountCommand;
use App\Engine\Drivers\Accounts\Commands\ShowAccountLoginChallenge\ShowAccountLoginChallengeCommand;
use App\Engine\Drivers\Accounts\Commands\StartAccountLogin\StartAccountLoginCommand;
use App\Engine\Drivers\Accounts\Data\CreateAccountData;
use App\Engine\Drivers\Accounts\Data\LoginChallengeData;
use App\Engine\Drivers\Accounts\Data\StartAccountLoginData;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Pages\Setups\AccountsSetupPage;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use PhpOption\Some;

#[Tests(AccountsSetupPage::class)]
final class AccountsSetupPageTest extends EngineTestCase
{
    private const string FOLDER = '01JAAAAAAAAAAAAAAAAAAAAAAA';

    private const string DEVICE_PAGE = 'https://auth.openai.com/codex/device';

    private const string DEVICE_CODE = 'FAKE-CODE1';

    public function test_the_step_offers_both_providers_and_lists_connected_accounts(): void
    {
        config(['journal.accounts.root' => storage_path('framework/testing/accounts-'.uniqid())]);
        $user = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));
        $data = new CreateAccountData(new ClaudeAccountProvider(), 'Work', 'a-setup-token');
        $this->dispatch(new CreateAccountCommand(self::FOLDER, $data));

        $this->actingAs($user)->get('/setup/accounts')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Accounts')
            ->where('layout.options.0.choice', 'claude')
            ->where('layout.options.1.choice', 'codex')
            ->where('header.stage', 4)
            ->where('backHref', route('setup.connected'))
            ->where('nextHref', route('setup.ready'))
            ->where('runningLogins', [])
            ->where('signingLayouts', [])
            ->where('accounts.0.label', 'Work'));
    }

    public function test_a_running_sign_in_shows_its_signing_step_and_code(): void
    {
        Queue::fake();
        $user = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));
        $data = new StartAccountLoginData(new CodexAccountProvider());
        $started = $this->asActor($user, fn () => $this->dispatch(new StartAccountLoginCommand($data)));
        $challenge = new LoginChallengeData(self::DEVICE_PAGE, new Some(self::DEVICE_CODE));
        $this->dispatch(new ShowAccountLoginChallengeCommand($started->id, $challenge));

        $this->actingAs($user)->get('/setup/accounts')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Accounts')
            ->where('runningLogins.0.challengeCode', self::DEVICE_CODE)
            ->where('runningLogins.0.challengeUrl', self::DEVICE_PAGE)
            ->where('signingLayouts.0.title', fn (string $title): bool => str_ends_with($title, 'Codex'))
            ->where('signingLayouts.0.isCentred', true));
    }
}
