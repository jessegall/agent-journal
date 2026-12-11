<?php

declare(strict_types=1);

namespace Domain\Agents\Tests\Pages;

use App\Engine\Drivers\Accounts\Commands\CreateAccount\CreateAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateAccountData;
use App\Engine\Drivers\Accounts\Enums\AccountProvider;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Agents\Http\Pages\AccountsIndexPage;
use Inertia\Testing\AssertableInertia;

#[Tests(AccountsIndexPage::class)]
final class AccountsIndexPageTest extends EngineTestCase
{
    public function test_the_accounts_show_beside_the_agents_with_their_provider(): void
    {
        config(['journal.accounts.root' => storage_path('framework/testing/accounts-'.uniqid())]);
        $actorId = $this->actor()->getKey();
        $data = new CreateAccountData('01JAAAAAAAAAAAAAAAAAAAAAAA', AccountProvider::Codex, 'Work', 'an-api-key');
        $this->dispatch(new CreateAccountCommand($actorId, $data));

        $this->get('/agents/accounts')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('agents/Accounts')
            ->where('frame.title', 'Accounts')
            ->where('results.items.0.label', 'Work')
            ->where('results.items.0.line', AccountProvider::Codex->label())
            ->where('frame.views.0.isCurrent', false)
            ->where('frame.views.1.isCurrent', true)
            ->where('frame.forms.0.url', route('setup.accounts.store', ['provider' => 'claude'])));
    }

    public function test_the_agents_view_is_chosen_on_the_agents_list(): void
    {
        $this->actor();

        $this->get('/agents')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.views.0.isCurrent', true)
            ->where('frame.views.1.href', route('agents.accounts')));
    }
}
