<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\Contracts\CoreDomain;
use App\Engine\Domains\Contracts\ExtensionProvider;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Drivers\Accounts\Events\AccountEvent;
use App\Engine\Drivers\DisposableAgents\DisposableAgentSettings;
use App\Engine\Presence\Jobs\SetStaleActorsOffline;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\ModelSearch;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\SettingDeclaration;
use App\Engine\Shell\Events\ProcessFinished;
use App\Enums\Icon;
use App\Http\Screens\Contracts\ScreenProvider;
use Domain\Core\Agents\Commands\AssignSubagent\AssignSubagentCommand;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Commands\MoveAgentsToAccount\MoveAgentsToAccountCommand;
use Domain\Core\Agents\Commands\ObserveNativeSubagent\ObserveNativeSubagentCommand;
use Domain\Core\Agents\Commands\RecordTurnDelivery\RecordTurnDeliveryCommand;
use Domain\Core\Agents\Commands\ResumeTurnDelivery\ResumeTurnDeliveryCommand;
use Domain\Core\Agents\Commands\StartAgentWait\StartAgentWaitCommand;
use Domain\Core\Agents\Commands\StartConversation\StartConversationCommand;
use Domain\Core\Agents\Commands\SwitchAgentAccount\SwitchAgentAccountCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Http\Menus\AccountMenu;
use Domain\Core\Agents\Http\Pages\AccountAgentsPage;
use Domain\Core\Agents\Http\Pages\AccountShowPage;
use Domain\Core\Agents\Http\Pages\AccountSignInPage;
use Domain\Core\Agents\Http\Pages\AccountsIndexPage;
use Domain\Core\Agents\Http\Pages\AgentShowPage;
use Domain\Core\Agents\Http\Pages\AgentsIndexPage;
use Domain\Core\Agents\Http\Pages\Setups\AccountsSetupPage;
use Domain\Core\Agents\Instructions\AgentNamePlaceholder;
use Domain\Core\Agents\Listeners\EndNativeSubagent;
use Domain\Core\Agents\Listeners\MoveAgentsWithoutAccount;
use Domain\Core\Agents\Listeners\ObserveNativeSubagent;
use Domain\Core\Agents\Listeners\ReplyAfterCommandsEnded;
use Domain\Core\Agents\Mcp\Tools\CreateAgentTool;
use Domain\Core\Agents\Mcp\Tools\DeleteAgentTool;
use Domain\Core\Agents\Mcp\Tools\IndexAgentsTool;
use Domain\Core\Agents\Mcp\Tools\StartAgentWaitTool;
use Domain\Core\Agents\Mcp\Tools\UpdateAgentTool;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\States\AgentsRootState;
use Domain\Core\Agents\States\ClassifyCommandsState;
use Domain\Core\Agents\States\HeldNoticesState;
use Domain\Core\Agents\States\MessagesState;
use Domain\Core\Agents\States\PublishedTextState;
use Domain\Core\Agents\States\ReplyToMessageState;
use Domain\Core\Agents\States\ShellLineState;
use Domain\Core\Agents\States\StopTurnState;
use Domain\Core\Agents\States\SubagentResultState;
use Domain\Core\Agents\States\SubagentState;
use Domain\Core\Agents\States\TurnMessagesState;
use Domain\Core\Agents\States\WaitingState;
use Domain\Core\Agents\Support\AgentDriverSource;
use Domain\Core\Inboxes\InboxesDomain;
use Override;

/**
 * The Agents domain: the named, numbered profiles of actors.
 */
final readonly class AgentsDomain implements CoreDomain, ExtensionProvider, ScreenProvider
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('agents.domain.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function description(): string
    {
        return __('agents.domain.description');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [InboxesDomain::class],
        );
    }

    /**
     * The one class other domains read and write it through.
     *
     * @return class-string<Contracts\AgentsApi>
     */
    public function api(): string
    {
        return AgentsApi::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function commands(): array
    {
        return [
            AssignSubagentCommand::class,
            ObserveNativeSubagentCommand::class,
            CreateAgentCommand::class,
            StartConversationCommand::class,
            UpdateAgentCommand::class,
            DeleteAgentCommand::class,
            StartAgentWaitCommand::class,
            MoveAgentsToAccountCommand::class,
            SwitchAgentAccountCommand::class,
            HoldAgentNoticeCommand::class,
            RecordTurnDeliveryCommand::class,
            ResumeTurnDeliveryCommand::class,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tools(): array
    {
        return [
            IndexAgentsTool::class,
            CreateAgentTool::class,
            UpdateAgentTool::class,
            DeleteAgentTool::class,
            StartAgentWaitTool::class,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listeners(): array
    {
        return [
            AccountEvent::class => [MoveAgentsWithoutAccount::class],
            ProcessFinished::class => [ReplyAfterCommandsEnded::class],
            HookCalled::class => [ObserveNativeSubagent::class],
            DriverRunEnded::class => [EndNativeSubagent::class],
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function routes(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function screens(): array
    {
        return [
            AgentsIndexPage::class,
            AgentShowPage::class,
            AccountsIndexPage::class,
            AccountSignInPage::class,
            AccountShowPage::class,
            AccountAgentsPage::class,
            AccountsSetupPage::class,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recordTypes(): array
    {
        return ['agent' => Agent::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new ModelSearch(Agent::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settings(): array
    {
        return [
            SettingDeclaration::number(
                SetStaleActorsOffline::OFFLINE_AFTER_MINUTES,
                __('agents.settings.offline_after.label'),
                __('agents.settings.offline_after.description'),
                SettingGroup::Domain,
                15,
                __('agents.settings.offline_after.unit'),
            ),
            SettingDeclaration::number(
                ShellLineState::TOOL_USES_BEFORE_CLASSIFYING,
                __('agents.settings.label'),
                __('agents.settings.description'),
                SettingGroup::Domain,
                5,
                __('agents.settings.unit'),
            ),
            ...DisposableAgentSettings::declarations(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function states(): array
    {
        return [
            AgentsRootState::class,
            MessagesState::class,
            SubagentState::class,
            SubagentResultState::class,
            TurnMessagesState::class,
            ReplyToMessageState::class,
            PublishedTextState::class,
            HeldNoticesState::class,
            StopTurnState::class,
            ShellLineState::class,
            ClassifyCommandsState::class,
            WaitingState::class,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'agents.index',
                __('agents.navigation.label.agents'),
                Icon::Agents,
                section: NavigationSection::Main,
                position: 20,
            ),
            new NavigationItem(
                'accounts.index',
                __('agents.navigation.label.accounts'),
                Icon::Accounts,
                section: NavigationSection::Main,
                position: 30,
            ),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function extensions(): array
    {
        return [AgentDriverSource::class, AgentNamePlaceholder::class, InboxSubject::class, AccountMenu::class];
    }
}
