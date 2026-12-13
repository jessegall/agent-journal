<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Http\Menus\AccountMenu;
use Domain\Core\Agents\Http\Pages\AccountShowPage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Inertia\Testing\AssertableInertia;

#[Tests(AccountShowPage::class)]
final class AccountShowPageTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_an_account_shows_beside_the_list_with_its_agents_and_a_way_to_remove_it(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');
        $agent = $this->agentOn($accountId);

        $this->get("/accounts/{$accountId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('selectedKey', $accountId)
            ->where('reader.title', 'Work')
            ->where('reader.contextMenu', AccountMenu::markOf($accountId))
            ->where('reader.menu.groups.0.items.0.action.page.method', 'post')
            ->whereNot('reader.menu.groups.0.items.0.action.page.confirm', null)
            ->where('reader.sections.0.lines.0.text', $agent->name));
    }

    public function test_an_unknown_account_is_not_found(): void
    {
        $this->actor();

        $this->withExceptionHandling()->get('/accounts/01JZZZZZZZZZZZZZZZZZZZZZZZ')->assertNotFound();
    }
}
