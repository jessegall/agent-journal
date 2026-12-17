<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Actors\Contracts\ActorDriverSourceProvider;
use App\Engine\Domains\Contracts\CoreDomain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Drivers\Accounts\Events\AccountEvent;
use App\Engine\Instructions\Contracts\InstructionPlaceholderProvider;
use App\Engine\Presence\Jobs\SetStaleActorsOffline;
use App\Engine\Scripting\Contracts\ScriptRecipientProvider;
use App\Engine\Scripting\Contracts\ScriptTriggerProvider;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Sessions\Contracts\RunSubjectResolverProvider;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\NativeSubagentReported;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\SettingDeclaration;
use App\Engine\Shell\Events\ProcessFinished;
use App\Enums\Icon;
use App\Http\Menus\Contracts\ContextMenuProvider;
use App\Http\Pages\ActionDefinition;
use App\Http\Pages\Contracts\ActionMarkProvider;
use App\Http\Pages\Dto\MarkPreview;
use App\Http\Pages\Enums\MarkStep;
use App\Http\Screens\Contracts\ScreenProvider;
use Domain\Core\Actors\ActorsDomain;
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
use Domain\Core\Agents\Listeners\InterruptNativeSubagents;
use Domain\Core\Agents\Listeners\MoveAgentsWithoutAccount;
use Domain\Core\Agents\Listeners\ObserveNativeSubagent;
use Domain\Core\Agents\Listeners\ReplyAfterCommandsEnded;
use Domain\Core\Agents\Mcp\Tools\CreateAgentTool;
use Domain\Core\Agents\Mcp\Tools\DeleteAgentTool;
use Domain\Core\Agents\Mcp\Tools\IndexAgentsTool;
use Domain\Core\Agents\Mcp\Tools\StartAgentWaitTool;
use Domain\Core\Agents\Mcp\Tools\UpdateAgentTool;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Scripting\AgentRecipient;
use Domain\Core\Agents\Scripting\PromptSubmittedTrigger;
use Domain\Core\Agents\Scripting\SessionEndedTrigger;
use Domain\Core\Agents\Scripting\SessionResumedTrigger;
use Domain\Core\Agents\Scripting\SessionStartedTrigger;
use Domain\Core\Agents\Scripting\StopRequestedTrigger;
use Domain\Core\Agents\Scripting\SubagentStartedTrigger;
use Domain\Core\Agents\Scripting\SubagentStoppedTrigger;
use Domain\Core\Agents\Scripting\ToolFinishedTrigger;
use Domain\Core\Agents\Scripting\ToolRequestedTrigger;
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
final readonly class AgentsDomain implements ActionMarkProvider, ActorDriverSourceProvider, ContextMenuProvider, CoreDomain, InstructionPlaceholderProvider, RunSubjectResolverProvider, ScreenProvider, ScriptRecipientProvider, ScriptTriggerProvider
{
    #[Override]
    public function title(): string
    {
        return __('agents.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('agents.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [
                ActorsDomain::class,
                InboxesDomain::class,
            ],
        );
    }

    #[Override]
    public function api(): string
    {
        return AgentsApi::class;
    }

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

    #[Override]
    public function actionMarks(): array
    {
        $line = new MarkPreview(__('agents.mark.request'), Icon::Agents);

        return [
            new ActionDefinition('agents', MarkStep::Request, $line, isDefault: true),
        ];
    }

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

    #[Override]
    public function listeners(): array
    {
        return [
            AccountEvent::class => [
                MoveAgentsWithoutAccount::class,
            ],
            ProcessFinished::class => [
                ReplyAfterCommandsEnded::class,
            ],
            NativeSubagentReported::class => [
                ObserveNativeSubagent::class,
            ],
            DriverRunEnded::class => [
                InterruptNativeSubagents::class,
            ],
        ];
    }

    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [];
    }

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

    #[Override]
    public function recordTypes(): array
    {
        return [
            'agent' => Agent::class,
        ];
    }

    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new AgentSearch();
    }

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
        ];
    }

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

    #[Override]
    public function contextMenus(): array
    {
        return [
            AccountMenu::class,
        ];
    }

    #[Override]
    public function actorDriverSources(): array
    {
        return [
            AgentDriverSource::class,
        ];
    }

    #[Override]
    public function runSubjectResolvers(): array
    {
        return [
            InboxRunSubjectResolver::class,
        ];
    }

    #[Override]
    public function instructionPlaceholders(): array
    {
        return [
            AgentNamePlaceholder::class,
        ];
    }

    #[Override]
    public function scriptTriggers(): array
    {
        return [
            SessionStartedTrigger::class,
            SessionResumedTrigger::class,
            PromptSubmittedTrigger::class,
            ToolRequestedTrigger::class,
            ToolFinishedTrigger::class,
            StopRequestedTrigger::class,
            SessionEndedTrigger::class,
            SubagentStartedTrigger::class,
            SubagentStoppedTrigger::class,
        ];
    }

    #[Override]
    public function scriptRecipients(): array
    {
        return [
            AgentRecipient::class,
        ];
    }
}
