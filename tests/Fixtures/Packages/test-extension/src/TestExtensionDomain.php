<?php

declare(strict_types=1);

namespace Domain\TestExtension;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\Events\SettingUpdated;
use App\Engine\Settings\SettingDeclaration;
use App\Http\AppContext\Contracts\SharedPropsProvider;
use App\Http\Attributes\DataResolver;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Agents\Events\AgentStartCreated;
use Domain\Core\Agents\Events\AgentStartMoved;
use Domain\Core\Inboxes\Events\AgentMessageRefused;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Delegation\DelegationDomain;
use Domain\Documents\DocumentsDomain;
use Domain\Integrations\Events\IntegrationChangeDecided;
use Domain\Integrations\IntegrationsDomain;
use Domain\JournalLinks\JournalLinksDomain;
use Domain\Plans\Events\PlanCompleted;
use Domain\Plans\PlansDomain;
use Domain\Profiles\ProfilesDomain;
use Domain\Projects\Events\ProjectBranchMoveAnswered;
use Domain\Projects\ProjectsDomain;
use Domain\Questions\QuestionsDomain;
use Domain\Scripts\ScriptsDomain;
use Domain\Tasks\TasksDomain;
use Domain\TestExtension\Commands\AddNotesProfile\AddNotesProfileCommand;
use Domain\TestExtension\Commands\AllowNotesReading\AllowNotesReadingCommand;
use Domain\TestExtension\Commands\ChangeNotesChatListing\ChangeNotesChatListingCommand;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Commands\ExtendNotesReading\ExtendNotesReadingCommand;
use Domain\TestExtension\Commands\ForbidNotesReading\ForbidNotesReadingCommand;
use Domain\TestExtension\Commands\LimitNotesProfile\LimitNotesProfileCommand;
use Domain\TestExtension\Commands\NoteWaitingTasks\NoteWaitingTasksCommand;
use Domain\TestExtension\Commands\PlanNotesReading\PlanNotesReadingCommand;
use Domain\TestExtension\Commands\RemoveNotesProfile\RemoveNotesProfileCommand;
use Domain\TestExtension\Commands\RequestNotesProgram\RequestNotesProgramCommand;
use Domain\TestExtension\Commands\StartNotesChat\StartNotesChatCommand;
use Domain\TestExtension\Commands\StartNotesReader\StartNotesReaderCommand;
use Domain\TestExtension\Commands\StartSourcedNotesReader\StartSourcedNotesReaderCommand;
use Domain\TestExtension\Commands\StopNotesAgent\StopNotesAgentCommand;
use Domain\TestExtension\Commands\TryNotesAgentStart\TryNotesAgentStartCommand;
use Domain\TestExtension\Dispatchers\ArchiveDispatcher;
use Domain\TestExtension\Dispatchers\NotesDispatcher;
use Domain\TestExtension\Events\TestNoteEvent;
use Domain\TestExtension\Examples\NotesExample;
use Domain\TestExtension\Http\Menus\NotesLimitProfileMenuExtension;
use Domain\TestExtension\Http\Menus\NotesProfileMenuExtension;
use Domain\TestExtension\Http\Menus\NotesProjectMenuExtension;
use Domain\TestExtension\Http\Menus\NotesRemoveProfileMenuExtension;
use Domain\TestExtension\Http\NoteCounter;
use Domain\TestExtension\Http\NotesHelpFront;
use Domain\TestExtension\Http\NotesNavigation;
use Domain\TestExtension\Http\NotesVisibility;
use Domain\TestExtension\Http\NoteTitleSource;
use Domain\TestExtension\Http\Pages\NotesAgentPage;
use Domain\TestExtension\Http\Pages\NotesChatPage;
use Domain\TestExtension\Http\Pages\NotesDocumentPage;
use Domain\TestExtension\Http\Pages\NotesDocumentsPage;
use Domain\TestExtension\Http\Pages\NotesIndexPage;
use Domain\TestExtension\Http\Pages\NotesRoleNewPage;
use Domain\TestExtension\Http\Pages\NotesRoleShowPage;
use Domain\TestExtension\Http\Pages\NotesWaitingPage;
use Domain\TestExtension\Http\Pages\Setup\NotesReadingSetupPage;
use Domain\TestExtension\Http\Pages\Setup\NotesWritingSetupPage;
use Domain\TestExtension\Listeners\CreateNoteOfPlan;
use Domain\TestExtension\Listeners\KeepDecidedChange;
use Domain\TestExtension\Listeners\KeepProgramAllowance;
use Domain\TestExtension\Listeners\KeepRefusedMessage;
use Domain\TestExtension\Listeners\NoteAgentWaiting;
use Domain\TestExtension\Listeners\NoteBranchMove;
use Domain\TestExtension\Listeners\NoteProgramReplied;
use Domain\TestExtension\Mcp\Tools\AddNoteTool;
use Domain\TestExtension\Mcp\Tools\ReadAgentTool;
use Domain\TestExtension\Mcp\Tools\ReadChatsTool;
use Domain\TestExtension\Mcp\Tools\ReadMessagesTool;
use Domain\TestExtension\Mcp\Tools\StartNotesReaderTool;
use Domain\TestExtension\Messages\NotesMessageGuard;
use Domain\TestExtension\Models\Note;
use Domain\TestExtension\Models\ProgramAllowance;
use Domain\TestExtension\Setup\NotesSetup;
use Domain\TestExtension\States\NotesRootState;
use Domain\TestExtension\States\QuestionNoteState;
use Domain\TestExtension\Support\NotesSwitchOffNotice;
use Domain\TestExtension\Support\WaitingNoteSource;
use Domain\TestExtension\Tasks\NoteBeforeDone;
use Domain\TestExtension\Triggers\NoteCreatedTrigger;
use Domain\TestExtension\Tunnels\Harbor;
use Domain\Toolkits\Events\AgentProgramAnswered;
use Domain\Toolkits\ToolkitsDomain;
use Override;

/**
 * Journal Test Extension: notes, on a page of their own and beside every chat, in a journal without scripts.
 */
#[Registers(
    models: [
        'test-note' => Note::class,
        'test-extension-program-allowance' => ProgramAllowance::class,
    ],
    commands: [
        StartNotesReaderCommand::class,
        StartSourcedNotesReaderCommand::class,
        AddNotesProfileCommand::class,
        LimitNotesProfileCommand::class,
        RemoveNotesProfileCommand::class,
        CreateTestNoteCommand::class,
        StartNotesChatCommand::class,
        PlanNotesReadingCommand::class,
        ExtendNotesReadingCommand::class,
        AllowNotesReadingCommand::class,
        ForbidNotesReadingCommand::class,
        NoteWaitingTasksCommand::class,
        StopNotesAgentCommand::class,
        TryNotesAgentStartCommand::class,
        RequestNotesProgramCommand::class,
        ChangeNotesChatListingCommand::class,
    ],
    tools: [
        StartNotesReaderTool::class,
        AddNoteTool::class,
        ReadAgentTool::class,
        ReadMessagesTool::class,
        ReadChatsTool::class,
    ],
    states: [NotesRootState::class, QuestionNoteState::class],
    pages: [
        NotesIndexPage::class,
        NotesAgentPage::class,
        NotesChatPage::class,
        NotesWaitingPage::class,
        NotesDocumentsPage::class,
        NotesDocumentPage::class,
        NotesRoleNewPage::class,
        NotesRoleShowPage::class,
        NotesWritingSetupPage::class,
        NotesReadingSetupPage::class,
    ],
    extensions: [
        Harbor::class,
        NotesHelpFront::class,
        NotesExample::class,
        NoteBeforeDone::class,
        NotesMessageGuard::class,
        NotesNavigation::class,
        NotesSetup::class,
        NotesProfileMenuExtension::class,
        NotesLimitProfileMenuExtension::class,
        NotesRemoveProfileMenuExtension::class,
        NotesProjectMenuExtension::class,
        NotesSwitchOffNotice::class,
        NoteTitleSource::class,
        NoteCounter::class,
        NotesVisibility::class,
        WaitingNoteSource::class,
        NoteCreatedTrigger::class,
    ],
    disables: [ScriptsDomain::class, ArchiveDispatcher::class],
    dispatchers: [NotesDispatcher::class, ArchiveDispatcher::class],
)]
final readonly class TestExtensionDomain implements Domain, SharedPropsProvider
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('test_extension.domain.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function description(): string
    {
        return __('test_extension.domain.description');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [AgentsDomain::class, ChatDomain::class, InboxesDomain::class],
            optional: [
                DelegationDomain::class,
                DocumentsDomain::class,
                IntegrationsDomain::class,
                JournalLinksDomain::class,
                PlansDomain::class,
                ProfilesDomain::class,
                ProjectsDomain::class,
                QuestionsDomain::class,
                ScriptsDomain::class,
                TasksDomain::class,
                ToolkitsDomain::class,
            ],
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listeners(): array
    {
        return [
            AgentMessageRefused::class => [KeepRefusedMessage::class],
            AgentProgramAnswered::class => [NoteProgramReplied::class],
            AgentStartCreated::class => [NoteAgentWaiting::class],
            AgentStartMoved::class => [NoteAgentWaiting::class],
            IntegrationChangeDecided::class => [KeepDecidedChange::class],
            PlanCompleted::class => [CreateNoteOfPlan::class],
            ProjectBranchMoveAnswered::class => [NoteBranchMove::class],
            SettingUpdated::class => [KeepProgramAllowance::class],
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
        return [dirname(__DIR__).'/routes/web.php'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settings(): array
    {
        return [
            // Written out: a key behind a constant is not read before the package is installed.
            SettingDeclaration::switch(
                'test_extension.add_programs',
                __('test_extension.settings.add_programs.label'),
                __('test_extension.settings.add_programs.description'),
                SettingGroup::Domain,
            ),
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
                'test-notes.index',
                __('test_extension.navigation.label'),
                new ExtensionIcon('test-extension:note'),
                position: 5,
            ),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sharedProps(): array
    {
        return ['notes' => DataResolver::liveReadOf($this->newestTitles(...), [TestNoteEvent::class])];
    }

    /**
     * The titles of the newest notes.
     *
     * @return list<string>
     */
    private function newestTitles(): array
    {
        return Note::query()->latest('id')->limit(50)->textsOf('title');
    }
}
