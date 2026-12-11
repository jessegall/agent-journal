<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Drivers\Accounts\Commands\CreateAccount\CreateAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateAccountData;
use App\Engine\Drivers\Accounts\Enums\AccountProvider;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Pages\Setups\AccountsSetupPage;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

#[Tests(AccountsSetupPage::class)]
final class AccountsSetupPageTest extends EngineTestCase
{
    private const string FOLDER = '01JAAAAAAAAAAAAAAAAAAAAAAA';

    public function test_the_step_offers_both_providers_and_lists_connected_accounts(): void
    {
        config(['journal.accounts.root' => storage_path('framework/testing/accounts-'.uniqid())]);
        $user = User::createFirst('Ada', 'ada@example.com', 'secret-words');
        $data = new CreateAccountData(self::FOLDER, AccountProvider::Claude, 'Work', 'a-setup-token');
        $this->dispatch(new CreateAccountCommand($this->actor()->getKey(), $data));

        $this->actingAs($user)->get('/setup/accounts')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Accounts')
            ->where('layout.options.0.choice', 'claude')
            ->where('layout.options.1.choice', 'codex')
            ->where('accounts.0.label', 'Work'));
    }
}
