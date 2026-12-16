<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Pages;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Drivers\Accounts\Commands\CreateAccount\CreateAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateAccountData;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Http\Menus\AccountMenu;
use Domain\Core\Agents\Http\Pages\AccountsIndexPage;
use Inertia\Testing\AssertableInertia;

#[PageTest(AccountsIndexPage::class)]
final class AccountsIndexPageTest extends EngineTestCase
{
    public function test_the_accounts_show_with_their_provider_and_the_add_account_action(): void
    {
        config(['journal.accounts.root' => storage_path('framework/testing/accounts-'.uniqid())]);

        $actorId = $this->actor()->getKey();

        $data = CreateAccountData::from([
            'provider' => new CodexAccountProvider(),
            'label' => 'Work',
            'secret' => 'an-api-key',
        ]);

        $this->dispatch(new CreateAccountCommand('01JAAAAAAAAAAAAAAAAAAAAAAA', $data));

        $this->get('/accounts')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.title', 'Accounts')
            ->where('results.items.0.label', 'Work')
            ->where('results.items.0.contextMenu', AccountMenu::markOf('01JAAAAAAAAAAAAAAAAAAAAAAA'))
            ->where('results.items.0.line', new CodexAccountProvider()->label())
            ->where('landing.ways.0.line', __('agents.accounts.way_line'))
            ->where('frame.actions.primary.dialog', 'accounts.add')
            ->has('addAccount.providers', 2));
    }
}
