<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Pages;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Commands\ShareAccount\ShareAccountCommand;
use App\Engine\Options\Option;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\MenuRequest;
use Domain\Core\Agents\Data\AddAccountDialogData;
use Domain\Core\Agents\Http\Menus\AccountMenu;
use Domain\Core\Agents\Http\Menus\Actions\RenameAccountMenuActionData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(AccountMenu::class)]
final class AccountMenuTest extends EngineTestCase
{
    use CountsDatabaseQueries;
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

    public function test_an_account_the_journal_holds_offers_to_sign_in_again(): void
    {
        $actor = $this->actor();
        $accountId = $this->codexAccount('Work');

        $groups = $this->open($accountId, $actor)->get()->toArray()['groups'];
        $items = array_merge(...array_column($groups, 'items'));
        $signInLabel = __('agents.add_account_dialog.sign_in_again_action.label');
        $signIn = array_find($items, static fn (array $item): bool => $item['label'] === $signInLabel);

        $this->assertSame(
            AddAccountDialogData::addAction()->dialog->get()->key,
            $signIn['action']['page']['dialog']['key'],
        );

        $this->assertSame($accountId, $signIn['action']['page']['dialog']['recordId']);
    }

    public function test_the_question_before_a_delete_names_the_account_the_agents_go_on_with(): void
    {
        $actor = $this->actor();

        $this->codexAccount('Home');

        $accountId = $this->codexAccount('Work');
        $groups = $this->open($accountId, $actor)->get()->toArray()['groups'];
        $consequence = __('agents.account.others_left', ['label' => 'Home']);

        $this->assertStringContainsString($consequence, end($groups)['items'][0]['action']['page']['confirm']);
    }

    public function test_the_question_says_what_the_agents_of_another_user_do(): void
    {
        $actor = $this->actor();
        $other = $this->newActor();

        $homeId = $this->codexAccount('Home');
        $accountId = $this->codexAccount('Work');

        $this->asActor($other, fn (): AgentResource => $this->agentOn($accountId));
        $this->dispatch(new ShareAccountCommand($homeId, false));
        $this->dispatch(new ShareAccountCommand($accountId, false));

        $label = new CodexAccountProvider()->label();
        $read = $this->recordsReadFrom('agents', fn () => $this->open($accountId, $actor));
        $groups = $this->open($accountId, $actor)->get()->toArray()['groups'];
        $consequence = __('agents.account.none_left', ['label' => $label]);

        $this->assertStringContainsString($consequence, end($groups)['items'][0]['action']['page']['confirm']);
        $this->assertSame(1, $read);

        DB::statement('set local enable_seqscan = off');
        $owners = Agent::query()->onAccount($accountId)->whereNotNull('owner_actor_id')->distinct()
            ->select('owner_actor_id');
        $accounts = Agent::query()->onAccounts([$accountId, $homeId]);
        $ownersPlan = DB::selectOne('explain (format json) '.$owners->toSql(), $owners->getBindings());
        $accountsPlan = DB::selectOne('explain (format json) '.$accounts->toSql(), $accounts->getBindings());

        $this->assertStringContainsString('agents_account_id_index', $ownersPlan->{'QUERY PLAN'});
        $this->assertStringContainsString('agents_account_id_index', $accountsPlan->{'QUERY PLAN'});
    }

    public function test_every_account_can_be_renamed_in_its_card(): void
    {
        $actor = $this->actor();
        $accountId = $this->codexAccount('Work');

        $menu = $this->open($accountId, $actor)->get()->toArray();
        $items = array_merge(...array_column($menu['groups'], 'items'));
        $types = array_column(array_column($items, 'action'), 'type');

        $this->assertContains(RenameAccountMenuActionData::TYPENAME, $types);
        $this->assertSame([], $menu['forms']);
    }

    public function test_an_unknown_account_is_unavailable(): void
    {
        $this->assertTrue($this->open('01JZZZZZZZZZZZZZZZZZZZZZZZ', $this->actor())->isEmpty());
    }

    public function test_an_account_somebody_else_manages_has_no_menu(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');

        $this->assertTrue($this->open($accountId, $this->newActor())->isEmpty());
    }

    private function open(string $accountId, Actor $actor): Option
    {
        $request = new MenuRequest(AccountMenu::KEY, $accountId, $actor);

        return $this->app->make(ContextMenuRegistry::class)->open($request);
    }
}
