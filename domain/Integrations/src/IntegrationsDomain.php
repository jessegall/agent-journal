<?php

declare(strict_types=1);

namespace Domain\Integrations;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Options\Option;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\SettingDeclaration;
use App\Engine\Updates\Contracts\GithubKeySource;
use App\Enums\Icon;
use App\Events\ActorLeft;
use App\Http\AppContext\Contracts\SharedPropsProvider;
use Domain\Automation\AutomationDomain;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\Events\InboxDeleted;
use Domain\Core\Inboxes\Events\InboxMemberAdded;
use Domain\Core\Inboxes\Events\InboxMemberRemoved;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Integrations\Actions\ActionApprovalGrant;
use Domain\Integrations\Actions\GithubIssueOfferSource;
use Domain\Integrations\Actions\ProfileActionLimit;
use Domain\Integrations\Actions\ReadActionsGrant;
use Domain\Integrations\Automation\AccountServiceSource;
use Domain\Integrations\Automation\AutomationAllowanceSource;
use Domain\Integrations\Automation\ErrorExample;
use Domain\Integrations\Commands\AcceptIntegrationProposal\AcceptIntegrationProposalCommand;
use Domain\Integrations\Commands\AddChatRepository\AddChatRepositoryCommand;
use Domain\Integrations\Commands\AllowIntegrationChange\AllowIntegrationChangeCommand;
use Domain\Integrations\Commands\AnswerOpenedRepositories\AnswerOpenedRepositoriesCommand;
use Domain\Integrations\Commands\AnswerRepositoryRequest\AnswerRepositoryRequestCommand;
use Domain\Integrations\Commands\AskForChatRepository\AskForChatRepositoryCommand;
use Domain\Integrations\Commands\ChooseProjectGithubAccount\ChooseProjectGithubAccountCommand;
use Domain\Integrations\Commands\ClaimSignInRenewal\ClaimSignInRenewalCommand;
use Domain\Integrations\Commands\ConnectGitServer\ConnectGitServerCommand;
use Domain\Integrations\Commands\CreateDescribedService\CreateDescribedServiceCommand;
use Domain\Integrations\Commands\CreateIntegrationAccount\CreateIntegrationAccountCommand;
use Domain\Integrations\Commands\CreateIntegrationCall\CreateIntegrationCallCommand;
use Domain\Integrations\Commands\CreateIntegrationChange\CreateIntegrationChangeCommand;
use Domain\Integrations\Commands\CreateIntegrationProposal\CreateIntegrationProposalCommand;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Commands\CreateRepositoryPublication\CreateRepositoryPublicationCommand;
use Domain\Integrations\Commands\CreateRepositoryRequest\CreateRepositoryRequestCommand;
use Domain\Integrations\Commands\DeleteAccountsOfUser\DeleteAccountsOfUserCommand;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Commands\DeleteOutdatedIntegrationChange\DeleteOutdatedIntegrationChangeCommand;
use Domain\Integrations\Commands\DeleteRepositoryGrant\DeleteRepositoryGrantCommand;
use Domain\Integrations\Commands\EndCloneAttempt\EndCloneAttemptCommand;
use Domain\Integrations\Commands\FinishIntegrationChange\FinishIntegrationChangeCommand;
use Domain\Integrations\Commands\ForgetRepositoryRefusal\ForgetRepositoryRefusalCommand;
use Domain\Integrations\Commands\KeepAgentParent\KeepAgentParentCommand;
use Domain\Integrations\Commands\KeepProjectGithubAccount\KeepProjectGithubAccountCommand;
use Domain\Integrations\Commands\KeepProviderIcon\KeepProviderIconCommand;
use Domain\Integrations\Commands\KeepRepositoryRefusal\KeepRepositoryRefusalCommand;
use Domain\Integrations\Commands\KeepServiceIcon\KeepServiceIconCommand;
use Domain\Integrations\Commands\LimitAgent\LimitAgentCommand;
use Domain\Integrations\Commands\LimitChats\LimitChatsCommand;
use Domain\Integrations\Commands\ListProjectOfChat\ListProjectOfChatCommand;
use Domain\Integrations\Commands\NoteImportCommit\NoteImportCommitCommand;
use Domain\Integrations\Commands\NoteKeyEnd\NoteKeyEndCommand;
use Domain\Integrations\Commands\NoteProviderRead\NoteProviderReadCommand;
use Domain\Integrations\Commands\PassImportCheck\PassImportCheckCommand;
use Domain\Integrations\Commands\RefreshServiceIcons\RefreshServiceIconsCommand;
use Domain\Integrations\Commands\RefuseImportCheck\RefuseImportCheckCommand;
use Domain\Integrations\Commands\RefuseIntegrationChange\RefuseIntegrationChangeCommand;
use Domain\Integrations\Commands\RefuseIntegrationProposal\RefuseIntegrationProposalCommand;
use Domain\Integrations\Commands\RefuseProjectGithubAccount\RefuseProjectGithubAccountCommand;
use Domain\Integrations\Commands\ReleaseSignInRenewal\ReleaseSignInRenewalCommand;
use Domain\Integrations\Commands\RemoveChatGithubAccounts\RemoveChatGithubAccountsCommand;
use Domain\Integrations\Commands\RemoveChatRepository\RemoveChatRepositoryCommand;
use Domain\Integrations\Commands\RenameIntegrationAccount\RenameIntegrationAccountCommand;
use Domain\Integrations\Commands\RenewConnectCode\RenewConnectCodeCommand;
use Domain\Integrations\Commands\RenewIntegrationAccount\RenewIntegrationAccountCommand;
use Domain\Integrations\Commands\RenewRepositoryImport\RenewRepositoryImportCommand;
use Domain\Integrations\Commands\RenewSignIn\RenewSignInCommand;
use Domain\Integrations\Commands\RequestUpdateUse\RequestUpdateUseCommand;
use Domain\Integrations\Commands\RestoreChatRepository\RestoreChatRepositoryCommand;
use Domain\Integrations\Commands\RestoreIntegrationDefinition\RestoreIntegrationDefinitionCommand;
use Domain\Integrations\Commands\ResumeImportCheck\ResumeImportCheckCommand;
use Domain\Integrations\Commands\SetChatAccount\SetChatAccountCommand;
use Domain\Integrations\Commands\SetNewChatAccess\SetNewChatAccessCommand;
use Domain\Integrations\Commands\SetUpdateUse\SetUpdateUseCommand;
use Domain\Integrations\Commands\StartCloneAttempt\StartCloneAttemptCommand;
use Domain\Integrations\Commands\StartPushAttempt\StartPushAttemptCommand;
use Domain\Integrations\Commands\TryServiceAgain\TryServiceAgainCommand;
use Domain\Integrations\Commands\TurnOffChatAccount\TurnOffChatAccountCommand;
use Domain\Integrations\Commands\UpdateDescribedService\UpdateDescribedServiceCommand;
use Domain\Integrations\Commands\UpdateIntegrationAccount\UpdateIntegrationAccountCommand;
use Domain\Integrations\Commands\UpdateRepositoryPublication\UpdateRepositoryPublicationCommand;
use Domain\Integrations\Http\AccountAccessSource;
use Domain\Integrations\Http\AccountRecipientReaderExtension;
use Domain\Integrations\Http\Cards\IntegrationsCard;
use Domain\Integrations\Http\ChatPageAddress;
use Domain\Integrations\Http\Data\ProviderIconPropsData;
use Domain\Integrations\Http\ImportLinesReaderExtension;
use Domain\Integrations\Http\IntegrationChangeCard;
use Domain\Integrations\Http\IntegrationProposalCard;
use Domain\Integrations\Http\Menus\GithubRepositoriesMenu;
use Domain\Integrations\Http\Menus\ProjectGithubAccountMenuExtension;
use Domain\Integrations\Http\Menus\PublishProjectMenuExtension;
use Domain\Integrations\Http\Pages\IntegrationCallsPage;
use Domain\Integrations\Http\Pages\IntegrationChangePage;
use Domain\Integrations\Http\Pages\IntegrationListPage;
use Domain\Integrations\Http\Pages\IntegrationProposalPage;
use Domain\Integrations\Http\Pages\IntegrationShowPage;
use Domain\Integrations\Http\Pages\IntegrationsIndexPage;
use Domain\Integrations\Http\Pages\ListedServicePage;
use Domain\Integrations\Http\Pages\Setups\GithubCommandSetupPage;
use Domain\Integrations\Http\Pages\Setups\GithubRepositoriesSetupPage;
use Domain\Integrations\Http\Pages\Setups\GithubSetupPage;
use Domain\Integrations\Http\Pages\Setups\GithubTokenSetupPage;
use Domain\Integrations\Http\ProjectRepositoryPart;
use Domain\Integrations\Http\ProjectRepositorySource;
use Domain\Integrations\Http\RepositoryRequestCard;
use Domain\Integrations\Http\Setups\GithubSetupOption;
use Domain\Integrations\Http\SkillReadFirstSource;
use Domain\Integrations\Http\Support\BuiltInProviderSites;
use Domain\Integrations\Http\Support\BuiltInServicePlace;
use Domain\Integrations\Jobs\DeleteOldIntegrationChange;
use Domain\Integrations\Jobs\FindServiceIcons;
use Domain\Integrations\Jobs\FinishLostIntegrationChange;
use Domain\Integrations\Jobs\NoteEndingKeys;
use Domain\Integrations\Jobs\ResumeImportChecks;
use Domain\Integrations\Jobs\ResumeProjectAccountChoices;
use Domain\Integrations\Jobs\UpdateUseRequester;
use Domain\Integrations\JournalLinks\GuestAccountsNotice;
use Domain\Integrations\JournalLinks\SharedChatWorkSource;
use Domain\Integrations\Listeners\DeleteAccountsOfDeletedUser;
use Domain\Integrations\Listeners\ForgetChatMembers;
use Domain\Integrations\Listeners\FreeSlotsAtStart;
use Domain\Integrations\Listeners\ListProjectOfChat;
use Domain\Integrations\Listeners\RemoveChatGithubAccountsOfDeletedUser;
use Domain\Integrations\Mcp\Tools\CallIntegrationActionTool;
use Domain\Integrations\Mcp\Tools\CreateIntegrationAccountTool;
use Domain\Integrations\Mcp\Tools\CreateIntegrationProposalTool;
use Domain\Integrations\Mcp\Tools\CreateRepositoryImportTool;
use Domain\Integrations\Mcp\Tools\DeleteIntegrationAccountTool;
use Domain\Integrations\Mcp\Tools\IndexIntegrationActionsTool;
use Domain\Integrations\Mcp\Tools\IndexIntegrationsTool;
use Domain\Integrations\Mcp\Tools\ReadIntegrationActionTool;
use Domain\Integrations\Mcp\Tools\ReadIntegrationChangeTool;
use Domain\Integrations\Mcp\Tools\ReadIntegrationDefinitionTool;
use Domain\Integrations\Mcp\Tools\ReadIntegrationProposalTool;
use Domain\Integrations\Mcp\Tools\ReadIntegrationTool;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationCall;
use Domain\Integrations\Models\IntegrationChange;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Models\RepositoryRefusal;
use Domain\Integrations\Models\RepositoryRequest;
use Domain\Integrations\Services\GithubVersionControl;
use Domain\Integrations\Services\GitlabVersionControl;
use Domain\Integrations\Services\GitServerVersionControl;
use Domain\Integrations\States\IntegrationsRootState;
use Domain\Integrations\Support\CommandsOutsideDispatch;
use Domain\Integrations\Support\ConnectedServerSource;
use Domain\Integrations\Support\GithubHostSource;
use Domain\Integrations\Support\GitRemoteSettings;
use Domain\Integrations\Support\KeepParentsOfDeletedAgent;
use Domain\Integrations\Support\OwnerGithubKeyReader;
use Domain\Integrations\Support\RepositoryImportSource;
use Domain\Integrations\Support\ServerRepositoryList;
use Domain\Integrations\Support\ServiceFileValidator;
use Domain\Integrations\Support\ServiceSwitchReader;
use Domain\Integrations\Support\TransferSlotKeeper;
use Domain\Integrations\Support\WaitingChangeSource;
use Domain\Integrations\Support\WaitingProposalSource;
use Domain\Integrations\Support\WaitingRepositorySource;
use Domain\Integrations\Triggers\BeforeIntegration;
use Domain\JournalLinks\JournalLinksDomain;
use Domain\Notifications\NotificationsDomain;
use Domain\Profiles\ProfilesDomain;
use Domain\Projects\Events\ProjectGivenToChat;
use Domain\Projects\ProjectsDomain;
use Domain\Skills\SkillsDomain;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Container\Container;
use Override;

/**
 * The Integrations domain: an actor's accounts with outside services, GitHub first, and the repositories cloned into
 * projects through them.
 */
#[Registers(
    models: [
        'integration' => IntegrationAccount::class,
        'integration_call' => IntegrationCall::class,
        'integration_change' => IntegrationChange::class,
        'integration_proposal' => IntegrationProposal::class,
        'repository_request' => RepositoryRequest::class,
    ],
    commands: [
        LimitAgentCommand::class,
        KeepAgentParentCommand::class,
        ForgetRepositoryRefusalCommand::class,
        KeepRepositoryRefusalCommand::class,
        KeepServiceIconCommand::class,
        KeepProviderIconCommand::class,
        RefreshServiceIconsCommand::class,
        AddChatRepositoryCommand::class,
        AskForChatRepositoryCommand::class,
        DeleteRepositoryGrantCommand::class,
        AnswerRepositoryRequestCommand::class,
        CreateRepositoryRequestCommand::class,
        RemoveChatRepositoryCommand::class,
        RestoreChatRepositoryCommand::class,
        SetChatAccountCommand::class,
        SetNewChatAccessCommand::class,
        SetUpdateUseCommand::class,
        RequestUpdateUseCommand::class,
        NoteKeyEndCommand::class,
        TurnOffChatAccountCommand::class,
        CreateIntegrationAccountCommand::class,
        ConnectGitServerCommand::class,
        UpdateIntegrationAccountCommand::class,
        RenameIntegrationAccountCommand::class,
        RenewConnectCodeCommand::class,
        RenewIntegrationAccountCommand::class,
        DeleteAccountsOfUserCommand::class,
        DeleteIntegrationAccountCommand::class,
        CreateDescribedServiceCommand::class,
        UpdateDescribedServiceCommand::class,
        RestoreIntegrationDefinitionCommand::class,
        TryServiceAgainCommand::class,
        RenewSignInCommand::class,
        NoteProviderReadCommand::class,
        ClaimSignInRenewalCommand::class,
        ReleaseSignInRenewalCommand::class,
        CreateIntegrationCallCommand::class,
        CreateIntegrationChangeCommand::class,
        AllowIntegrationChangeCommand::class,
        RefuseIntegrationChangeCommand::class,
        FinishIntegrationChangeCommand::class,
        DeleteOutdatedIntegrationChangeCommand::class,
        CreateIntegrationProposalCommand::class,
        AcceptIntegrationProposalCommand::class,
        RefuseIntegrationProposalCommand::class,
        CreateRepositoryImportCommand::class,
        StartCloneAttemptCommand::class,
        EndCloneAttemptCommand::class,
        RenewRepositoryImportCommand::class,
        ResumeImportCheckCommand::class,
        RefuseImportCheckCommand::class,
        PassImportCheckCommand::class,
        NoteImportCommitCommand::class,
        CreateRepositoryPublicationCommand::class,
        UpdateRepositoryPublicationCommand::class,
        StartPushAttemptCommand::class,
        ChooseProjectGithubAccountCommand::class,
        KeepProjectGithubAccountCommand::class,
        RefuseProjectGithubAccountCommand::class,
        RemoveChatGithubAccountsCommand::class,
        ListProjectOfChatCommand::class,
        AnswerOpenedRepositoriesCommand::class,
        LimitChatsCommand::class,
    ],
    tools: [
        CreateIntegrationAccountTool::class,
        DeleteIntegrationAccountTool::class,
        CreateRepositoryImportTool::class,
        IndexIntegrationsTool::class,
        ReadIntegrationTool::class,
        ReadIntegrationDefinitionTool::class,
        IndexIntegrationActionsTool::class,
        ReadIntegrationActionTool::class,
        CallIntegrationActionTool::class,
        ReadIntegrationChangeTool::class,
        CreateIntegrationProposalTool::class,
        ReadIntegrationProposalTool::class,
    ],
    pages: [
        IntegrationsIndexPage::class,
        ListedServicePage::class,
        IntegrationsCard::class,
        IntegrationListPage::class,
        IntegrationShowPage::class,
        IntegrationCallsPage::class,
        IntegrationChangePage::class,
        IntegrationProposalPage::class,
        GithubSetupPage::class,
        GithubCommandSetupPage::class,
        GithubTokenSetupPage::class,
        GithubRepositoriesSetupPage::class,
    ],
    states: [IntegrationsRootState::class],
    extensions: [
        BuiltInServicePlace::class,
        BuiltInProviderSites::class,
        WaitingRepositorySource::class,
        WaitingChangeSource::class,
        WaitingProposalSource::class,
        GithubVersionControl::class,
        GitlabVersionControl::class,
        GitServerVersionControl::class,
        ConnectedServerSource::class,
        GithubSetupOption::class,
        GithubRepositoriesMenu::class,
        GitRemoteSettings::class,
        GithubHostSource::class,
        ServerRepositoryList::class,
        ServiceFileValidator::class,
        RepositoryImportSource::class,
        ImportLinesReaderExtension::class,
        PublishProjectMenuExtension::class,
        ProjectGithubAccountMenuExtension::class,
        ProjectRepositoryPart::class,
        AccountRecipientReaderExtension::class,
        ChatPageAddress::class,
        AccountAccessSource::class,
        ProjectRepositorySource::class,
        FindServiceIcons::class,
        UpdateUseRequester::class,
        NoteEndingKeys::class,
        ReadActionsGrant::class,
        ActionApprovalGrant::class,
        ProfileActionLimit::class,
        AutomationAllowanceSource::class,
        CommandsOutsideDispatch::class,
        KeepParentsOfDeletedAgent::class,
        AccountServiceSource::class,
        ErrorExample::class,
        GithubIssueOfferSource::class,
        SharedChatWorkSource::class,
        GuestAccountsNotice::class,
        IntegrationChangeCard::class,
        IntegrationProposalCard::class,
        RepositoryRequestCard::class,
        DeleteOldIntegrationChange::class,
        ResumeImportChecks::class,
        ResumeProjectAccountChoices::class,
        FinishLostIntegrationChange::class,
        IntegrationProposal::class,
        IntegrationCall::class,
        RepositoryRefusal::class,
        BeforeIntegration::class,
        SkillReadFirstSource::class,
    ],
)]
final readonly class IntegrationsDomain implements Domain, GithubKeySource, SharedPropsProvider
{
    #[Override]
    public function title(): string
    {
        return __('integrations.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('integrations.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [InboxesDomain::class, AgentsDomain::class, ProjectsDomain::class],
            optional: [
                AutomationDomain::class,
                ProfilesDomain::class,
                ChatDomain::class,
                JournalLinksDomain::class,
                NotificationsDomain::class,
                SkillsDomain::class,
            ],
        );
    }

    #[Override]
    public function listeners(): array
    {
        return [
            ActorLeft::class => [RemoveChatGithubAccountsOfDeletedUser::class, DeleteAccountsOfDeletedUser::class],
            ProjectGivenToChat::class => [ListProjectOfChat::class],
            CommandStarting::class => [FreeSlotsAtStart::class],
            InboxDeleted::class => [ForgetChatMembers::class],
            InboxMemberAdded::class => [ForgetChatMembers::class],
            InboxMemberRemoved::class => [ForgetChatMembers::class],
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
        return [dirname(__DIR__).'/routes/web.php'];
    }

    #[Override]
    public function settings(): array
    {
        return [
            SettingDeclaration::switch(
                ServiceSwitchReader::GITHUB,
                __('integrations.settings.uses_github.label'),
                __('integrations.settings.uses_github.description'),
                SettingGroup::Domain,
                isOnByDefault: true,
            ),
            SettingDeclaration::switch(
                ServiceSwitchReader::GIT_SERVER,
                __('integrations.settings.uses_git_servers.label'),
                __('integrations.settings.uses_git_servers.description'),
                SettingGroup::Domain,
                isOnByDefault: true,
            ),
            SettingDeclaration::switch(
                IntegrationProposal::ENABLED,
                __('integrations.settings.agents_propose.label'),
                __('integrations.settings.agents_propose.description'),
                SettingGroup::Domain,
                isOnByDefault: true,
            ),
            SettingDeclaration::number(
                IntegrationProposal::KEPT,
                __('integrations.settings.proposals_kept.label'),
                __('integrations.settings.proposals_kept.description'),
                IntegrationProposal::KEPT_DEFAULT,
                __('integrations.settings.proposals_kept.unit'),
            ),
            SettingDeclaration::number(
                IntegrationCall::KEPT,
                __('integrations.settings.calls_kept.label'),
                __('integrations.settings.calls_kept.description'),
                IntegrationCall::KEPT_DEFAULT,
                __('integrations.settings.calls_kept.unit'),
            ),
            SettingDeclaration::number(
                RepositoryRefusal::KEPT,
                __('integrations.settings.repository_refusals_kept.label'),
                __('integrations.settings.repository_refusals_kept.description'),
                RepositoryRefusal::KEPT_DEFAULT,
                __('integrations.settings.repository_refusals_kept.unit'),
            ),
            SettingDeclaration::number(
                TransferSlotKeeper::PER_AGENT,
                __('integrations.settings.transfers_per_agent.label'),
                __('integrations.settings.transfers_per_agent.description'),
                TransferSlotKeeper::PER_AGENT_DEFAULT,
                __('integrations.settings.transfers_per_agent.unit'),
            ),
            SettingDeclaration::number(
                TransferSlotKeeper::TOGETHER,
                __('integrations.settings.transfers_together.label'),
                __('integrations.settings.transfers_together.description'),
                TransferSlotKeeper::TOGETHER_DEFAULT,
                __('integrations.settings.transfers_together.unit'),
            ),
        ];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'integrations.index',
                __('integrations.navigation.label'),
                Icon::Connections,
                section: NavigationSection::Projects,
                position: 30,
                words: [__('integrations.navigation.words')],
            ),
        );
    }

    #[Override]
    public function sharedProps(): array
    {
        return [ProviderIconPropsData::class];
    }

    #[Override]
    public function githubKey(): Option
    {
        return Container::getInstance()->make(OwnerGithubKeyReader::class)->read();
    }
}
