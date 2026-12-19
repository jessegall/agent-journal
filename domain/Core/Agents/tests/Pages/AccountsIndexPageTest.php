<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Pages;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Drivers\Accounts\Commands\CreateAccount\CreateAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateAccountData;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\UsageData;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Core\Actors\Contracts\ActorsApi;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\AddAccountDialogData;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Http\Menus\AccountMenu;
use Domain\Core\Agents\Http\Pages\AccountsIndexPage;
use Inertia\Testing\AssertableInertia;

#[PageTest(AccountsIndexPage::class)]
final class AccountsIndexPageTest extends EngineTestCase
{
    public function test_the_accounts_show_with_their_provider_and_the_add_account_action(): void
    {
        config(['journal.accounts.root' => storage_path('framework/testing/accounts-'.uniqid())]);

        $actorId = $this->actor()->actorId();

        $data = CreateAccountData::new(new CodexAccountProvider(), 'an-api-key', 'Work');

        $this->dispatch(new CreateAccountCommand('01JAAAAAAAAAAAAAAAAAAAAAAA', $data));

        $this->get('/accounts')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.title', 'Accounts')
            ->where('results.items.0.label', 'Work')
            ->where(
                'results.items.0.contextMenu.mark',
                MenuReferenceData::to(AccountMenu::class, '01JAAAAAAAAAAAAAAAAAAAAAAA')->mark,
            )
            ->where('results.items.0.line', new CodexAccountProvider()->label())
            ->where('landing.ways.0.line', __('agents.accounts.way_line'))
            ->where('frame.actions.primary.dialog.key', DialogReferenceData::to(AddAccountDialogData::class)->key)
            ->has('addAccount.providers', 2));
    }

    public function test_an_account_shows_how_full_the_context_is_of_the_agent_working_on_it(): void
    {
        config(['journal.accounts.root' => storage_path('framework/testing/accounts-'.uniqid())]);

        $accountId = $this->accountId();
        $actors = $this->domain(ActorsApi::class);
        $agentActor = $actors->findOrFail($actors->create()->id);

        $this->dispatch(
            new CreateAgentCommand(
                $agentActor->actorId(),
                $accountId,
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $this->get('/accounts')->assertInertia(
            fn (AssertableInertia $page) => $page->missing('results.items.0.usageBar'),
        );

        $command = new CreateDriverRunCommand(
            $agentActor->actorId(),
            'chat',
            DriverRun::hashOf('token'),
            StreamJsonDriver::class,
            DriverRunType::Turn,
            workingFolder: None::create(),
        );

        $runId = $this->dispatch($command)->id;

        $call = new HookCall(
            'PreToolUse',
            ['journal_context_percent' => 64],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));

        $this->get('/accounts')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.usageBar.fraction', 0.64)
            ->where('results.items.0.usageBar.label', UsageData::ofContext(64)->label));
    }
}
