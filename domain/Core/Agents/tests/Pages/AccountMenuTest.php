<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Pages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\Option;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\MenuRequest;
use Domain\Core\Agents\Data\AddAccountDialogData;
use Domain\Core\Agents\Http\Menus\AccountMenu;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;

#[Tests(AccountMenu::class)]
final class AccountMenuTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_an_account_offers_remove_last_and_asking_first(): void
    {
        $actor = $this->actor();
        $accountId = $this->codexAccount('Work');

        $groups = $this->open($accountId, $actor)->get()->toArray()['groups'];
        $removal = end($groups)['items'][0]['action']['page'];

        $this->assertSame('post', $removal['method']);
        $this->assertNotNull($removal['confirm']);
    }

    public function test_an_account_offers_sign_in_again_and_its_agents(): void
    {
        $actor = $this->actor();
        $accountId = $this->codexAccount('Work');

        $groups = $this->open($accountId, $actor)->get()->toArray()['groups'];
        $items = array_merge(...array_column($groups, 'items'));
        $signInLabel = __('agents.add_account_dialog.sign_in_again_action.label');
        $agentsLabel = __('agents.account.show_agents');
        $signIn = array_find($items, static fn (array $item): bool => $item['label'] === $signInLabel);
        $agents = array_find($items, static fn (array $item): bool => $item['label'] === $agentsLabel);

        $this->assertSame(AddAccountDialogData::addAction()->dialog, $signIn['action']['page']['dialog']);
        $this->assertSame(route('agents.account', $accountId), $agents['action']['page']['href']);
    }

    public function test_the_rename_form_gives_the_account_the_name_it_was_sent(): void
    {
        $actor = $this->actor();
        $accountId = $this->codexAccount('Work');

        $form = $this->open($accountId, $actor)->get()->forms[0];

        $this->from('/accounts')->post($form->url, ['label' => 'Home'])->assertRedirect('/accounts');

        $this->assertSame('Home', Account::query()->findOrFail($accountId)->label);
    }

    public function test_an_unknown_account_is_unavailable(): void
    {
        $this->assertTrue($this->open('01JZZZZZZZZZZZZZZZZZZZZZZZ', $this->actor())->isEmpty());
    }

    private function open(string $accountId, Actor $actor): Option
    {
        $request = MenuRequest::from(['key' => AccountMenu::KEY, 'subject' => $accountId, 'actor' => $actor]);

        return $this->app->make(ContextMenuRegistry::class)->open($request);
    }
}
