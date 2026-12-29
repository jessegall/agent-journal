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
use Domain\Delegation\DelegationDomain;
use Domain\JournalLinks\JournalLinksDomain;
use Domain\Plans\Events\PlanCompleted;
use Domain\Plans\PlansDomain;
use Domain\Profiles\ProfilesDomain;
use Domain\Projects\ProjectsDomain;
use Domain\Scripts\ScriptsDomain;
use Domain\Tasks\TasksDomain;
use Domain\TestExtension\Commands\AddNotesProfile\AddNotesProfileCommand;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Commands\LimitNotesProfile\LimitNotesProfileCommand;
use Domain\TestExtension\Commands\RemoveNotesProfile\RemoveNotesProfileCommand;
use Domain\TestExtension\Commands\StartNotesChat\StartNotesChatCommand;
use Domain\TestExtension\Commands\StartNotesReader\StartNotesReaderCommand;
use Domain\TestExtension\Http\Menus\NotesLimitProfileMenuExtension;
use Domain\TestExtension\Http\Menus\NotesProfileMenuExtension;
use Domain\TestExtension\Http\Menus\NotesProjectMenuExtension;
use Domain\TestExtension\Http\Menus\NotesRemoveProfileMenuExtension;
use Domain\TestExtension\Http\NotesHelpFront;
use Domain\TestExtension\Http\NotesNavigation;
use Domain\TestExtension\Http\NoteTitleReader;
use Domain\TestExtension\Http\Pages\NotesIndexPage;
use Domain\TestExtension\Http\Pages\NotesRoleNewPage;
use Domain\TestExtension\Http\Pages\NotesRoleShowPage;
use Domain\TestExtension\Listeners\CreateNoteOfPlan;
use Domain\TestExtension\Mcp\Tools\StartNotesReaderTool;
use Domain\TestExtension\Models\Note;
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
    ],
    tools: [StartNotesReaderTool::class],
    states: [NotesRootState::class],
    pages: [NotesIndexPage::class, NotesRoleNewPage::class, NotesRoleShowPage::class],
    extensions: [
        Harbor::class,
        NotesHelpFront::class,
        NoteBeforeDone::class,
        NotesNavigation::class,
        NotesProfileMenuExtension::class,
        NotesLimitProfileMenuExtension::class,
        NotesRemoveProfileMenuExtension::class,
        NotesProjectMenuExtension::class,
        NotesSwitchOffNotice::class,
        NoteTitleReader::class,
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
        return [PlanCompleted::class => [CreateNoteOfPlan::class]];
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
        return ['notes' => static fn (): array => Note::query()->latest('id')->pluck('title')->all()];
    }
}
