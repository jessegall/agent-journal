<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Http\Pages\AccountAgentsPage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Inertia\Testing\AssertableInertia;

#[PageTest(AccountAgentsPage::class)]
final class AccountAgentsPageTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_agents_list_shows_only_the_agents_on_the_account(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');
        $agent = $this->agentOn($accountId);

        $this->agentOn($this->codexAccount('Home'));

        $this->get(route('agents.account', $accountId))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', __('agents.title'))
            ->has('results.items', 1)
            ->where('results.items.0.key', $agent->id));
    }
}
