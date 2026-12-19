<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Pages;

use App\Engine\Drivers\Accounts\Commands\RecordAccountUsage\RecordAccountUsageCommand;
use App\Engine\Drivers\Accounts\Data\RecordAccountUsageData;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Core\Agents\Http\Menus\AccountMenu;
use Domain\Core\Agents\Http\Pages\AccountShowPage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Inertia\Testing\AssertableInertia;

#[PageTest(AccountShowPage::class)]
final class AccountShowPageTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_an_account_shows_beside_the_list_with_its_agents_and_a_way_to_remove_it(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');
        $agent = $this->agentOn($accountId);

        $response = $this->get("/accounts/{$accountId}");
        $groups = $response->inertiaProps('reader.menu.groups');
        $removal = end($groups)['items'][0]['action']['page'];

        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->where('selectedKey', $accountId)
            ->where('reader.title', 'Work')
            ->where('reader.contextMenu.mark', MenuReferenceData::to(AccountMenu::class, $accountId)->mark)
            ->where('reader.sections.0.lines.0.text', $agent->name));

        $this->assertSame('post', $removal['method']);
        $this->assertNotNull($removal['confirm']);
    }

    public function test_an_account_no_agent_uses_shows_one_empty_line(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');

        $this->get("/accounts/{$accountId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.emptyText', __('agents.account.no_agents')));
    }

    public function test_an_account_with_an_agent_shows_no_empty_line(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');

        $this->agentOn($accountId);

        $this->get("/accounts/{$accountId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('reader.emptyText'));
    }

    public function test_an_account_shows_the_tokens_its_turns_used_in_the_current_week(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');
        $data = RecordAccountUsageData::from(['usedTokens' => 1500]);

        $this->dispatch(new RecordAccountUsageCommand($accountId, $data));

        $usage = trans_choice('agents.account.used_tokens', 1500, ['count' => number_format(1500)]);

        $this->get("/accounts/{$accountId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.fields.3.label', __('agents.account.used_this_week'))
            ->where('reader.fields.3.value', $usage));
    }

    public function test_the_account_offers_the_agents_on_it(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');
        $groups = $this->get("/accounts/{$accountId}")->inertiaProps('reader.menu.groups');
        $items = array_merge(...array_column($groups, 'items'));
        $pages = array_column(array_column($items, 'action'), 'page');

        $this->assertContains(route('agents.account', $accountId), array_column($pages, 'href'));
    }

    public function test_an_unknown_account_is_not_found(): void
    {
        $this->actor();

        $this->withExceptionHandling()->get('/accounts/01JZZZZZZZZZZZZZZZZZZZZZZZ')->assertNotFound();
    }
}
