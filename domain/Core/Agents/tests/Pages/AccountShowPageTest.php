<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Http\Pages\AccountShowPage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Inertia\Testing\AssertableInertia;

#[PageTest(AccountShowPage::class)]
final class AccountShowPageTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_address_of_one_account_shows_every_account_with_that_one_in_view(): void
    {
        $this->actor();

        $this->codexAccount('Home');

        $accountId = $this->codexAccount('Work');

        $this->get("/accounts/{$accountId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('accounts/Index')
            ->has('accounts', 2)
            ->where('shownAccountId', $accountId));
    }

    public function test_an_unknown_account_is_not_found(): void
    {
        $this->actor();

        $this->withExceptionHandling()->get('/accounts/01JZZZZZZZZZZZZZZZZZZZZZZZ')->assertNotFound();
    }
}
