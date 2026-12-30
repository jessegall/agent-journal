<?php

declare(strict_types=1);

namespace Domain\TestExtension;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Http\AppContext\Contracts\SharedPropsProvider;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\Events\AgentMessageRefused;
use Domain\Delegation\DelegationDomain;
use Domain\JournalLinks\JournalLinksDomain;
use Domain\Plans\Events\PlanCompleted;
use Domain\Plans\PlansDomain;
use Domain\Profiles\ProfilesDomain;
use Domain\Projects\ProjectsDomain;
use Domain\Scripts\ScriptsDomain;
use Domain\Tasks\TasksDomain;
use Domain\TestExtension\Commands\AddNotesProfile\AddNotesProfileCommand;
use Domain\TestExtension\Commands\AllowNotesReading\AllowNotesReadingCommand;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Commands\ExtendNotesReading\ExtendNotesReadingCommand;
use Domain\TestExtension\Commands\ForbidNotesReading\ForbidNotesReadingCommand;
use Domain\TestExtension\Commands\LimitNotesProfile\LimitNotesProfileCommand;
use Domain\TestExtension\Commands\NoteWaitingTasks\NoteWaitingTasksCommand;
use Domain\TestExtension\Commands\PlanNotesReading\PlanNotesReadingCommand;
use Domain\TestExtension\Commands\RemoveNotesProfile\RemoveNotesProfileCommand;
use Domain\TestExtension\Commands\StartNotesChat\StartNotesChatCommand;
use Domain\TestExtension\Commands\StartNotesReader\StartNotesReaderCommand;
use Domain\TestExtension\Commands\StopNotesAgent\StopNotesAgentCommand;
use Domain\TestExtension\Http\Menus\NotesLimitProfileMenuExtension;
use Domain\TestExtension\Http\Menus\NotesProfileMenuExtension;
use Domain\TestExtension\Http\Menus\NotesProjectMenuExtension;
use Domain\TestExtension\Http\Menus\NotesRemoveProfileMenuExtension;
use Domain\TestExtension\Http\NoteCounts;
use Domain\TestExtension\Http\NotesHelpFront;
use Domain\TestExtension\Http\NotesNavigation;
use Domain\TestExtension\Http\NotesVisibility;
use Domain\TestExtension\Http\NoteTitleRows;
use Domain\TestExtension\Http\Pages\NotesAgentPage;
use Domain\TestExtension\Http\Pages\NotesIndexPage;
use Domain\TestExtension\Http\Pages\NotesRoleNewPage;
use Domain\TestExtension\Http\Pages\NotesRoleShowPage;
use Domain\TestExtension\Http\Pages\NotesWaitingPage;
use Domain\TestExtension\Http\Pages\Setup\NotesReadingSetupPage;
use Domain\TestExtension\Http\Pages\Setup\NotesWritingSetupPage;
use Domain\TestExtension\Listeners\CreateNoteOfPlan;
use Domain\TestExtension\Listeners\KeepRefusedMessage;
use Domain\TestExtension\Mcp\Tools\AddNoteTool;
use Domain\TestExtension\Mcp\Tools\ReadAgentTool;
use Domain\TestExtension\Mcp\Tools\ReadMessagesTool;
use Domain\TestExtension\Mcp\Tools\StartNotesReaderTool;
use Domain\TestExtension\Messages\NotesMessageGuard;
use Domain\TestExtension\Models\Note;
use Domain\TestExtension\Setup\NotesSetup;
use Domain\TestExtension\States\AnswerNoteState;
use Domain\TestExtension\States\NotesRootState;
use Domain\TestExtension\Support\NotesSwitchOffNotice;
use Domain\TestExtension\Support\WaitingNoteSource;
use Domain\TestExtension\Tasks\NoteBeforeDone;
use Domain\TestExtension\Tunnels\Harbor;
use Override;

/**
 * Journal Test Extension: notes, on a page of their own and beside every chat, in a journal without scripts.
 */
#[Registers(
    models: ['test-note' => Note::class],
    commands: [
        StartNotesReaderCommand::class,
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
    ],
    tools: [StartNotesReaderTool::class, AddNoteTool::class, ReadAgentTool::class, ReadMessagesTool::class],
    states: [NotesRootState::class, AnswerNoteState::class],
    pages: [
        NotesIndexPage::class,
        NotesAgentPage::class,
        NotesWaitingPage::class,
        NotesRoleNewPage::class,
        NotesRoleShowPage::class,
        NotesWritingSetupPage::class,
        NotesReadingSetupPage::class,
    ],
    extensions: [
        Harbor::class,
        NotesHelpFront::class,
        NoteBeforeDone::class,
        NotesMessageGuard::class,
        NotesNavigation::class,
        NotesSetup::class,
        NotesProfileMenuExtension::class,
        NotesLimitProfileMenuExtension::class,
        NotesRemoveProfileMenuExtension::class,
        NotesProjectMenuExtension::class,
        NotesSwitchOffNotice::class,
        NoteTitleRows::class,
        NoteCounts::class,
        NotesVisibility::class,
        WaitingNoteSource::class,
    ],
    disables: [ScriptsDomain::class],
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
            required: [AgentsDomain::class, ChatDomain::class],
            optional: [
                DelegationDomain::class,
                JournalLinksDomain::class,
                PlansDomain::class,
                ProfilesDomain::class,
                ProjectsDomain::class,
                ScriptsDomain::class,
                TasksDomain::class,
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
            PlanCompleted::class => [CreateNoteOfPlan::class],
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
        return [];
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
        return ['notes' => static fn (): array => Note::query()->latest('id')->limit(50)->pluck('title')->all()];
    }
}
