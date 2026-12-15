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

        $response = $this->get("/accounts/{$accountId}");
        $groups = $response->inertiaProps('reader.menu.groups');
        $removal = end($groups)['items'][0]['action']['page'];

        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->where('selectedKey', $accountId)
            ->where('reader.title', 'Work')
            ->where('reader.contextMenu', AccountMenu::markOf($accountId))
            ->where('reader.sections.0.lines.0.text', $agent->name));

        $this->assertSame('post', $removal['method']);
        $this->assertNotNull($removal['confirm']);
    }

    public function test_an_unknown_account_is_not_found(): void
    {
        $this->actor();

        $this->withExceptionHandling()->get('/accounts/01JZZZZZZZZZZZZZZZZZZZZZZZ')->assertNotFound();
    }
}
