<?php

declare(strict_types=1);

namespace Domain\Notes;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Enums\Icon;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Notes\Commands\CreateNote\CreateNoteCommand;
use Domain\Notes\Commands\DeleteNote\DeleteNoteCommand;
use Domain\Notes\Commands\MoveNotesOfProject\MoveNotesOfProjectCommand;
use Domain\Notes\Commands\ReadNote\ReadNoteCommand;
use Domain\Notes\Commands\UpdateNote\UpdateNoteCommand;
use Domain\Notes\Http\Extensions\NewNoteSpotlight;
use Domain\Notes\Http\Menus\NoteTextMenuExtension;
use Domain\Notes\Http\NoteCard;
use Domain\Notes\Http\NotePanelItemSource;
use Domain\Notes\Http\Pages\ChatNotePage;
use Domain\Notes\Http\Pages\ChatNotesPage;
use Domain\Notes\Http\Pages\NoteShowPage;
use Domain\Notes\Http\Pages\NotesIndexPage;
use Domain\Notes\Listeners\JoinNotesOfLinkedProject;
use Domain\Notes\Marks\ReadNoteMark;
use Domain\Notes\Mcp\Tools\CreateNoteTool;
use Domain\Notes\Mcp\Tools\DeleteNoteTool;
use Domain\Notes\Mcp\Tools\IndexNotesTool;
use Domain\Notes\Mcp\Tools\ReadNoteTool;
use Domain\Notes\Mcp\Tools\UpdateNoteTool;
use Domain\Notes\Models\Note;
use Domain\Notes\Overview\NoteOverviewSection;
use Domain\Notes\Support\ProjectNoteMover;
use Domain\Projects\Events\ProjectFolderLinked;
use Domain\Projects\ProjectsDomain;
use Domain\Tags\TagsDomain;
use Override;

/**
 * The Notes domain: facts kept for good with a project, such as the address of its server.
 */
#[Registers(
    models: ['note' => Note::class],
    commands: [
        CreateNoteCommand::class,
        UpdateNoteCommand::class,
        DeleteNoteCommand::class,
        ReadNoteCommand::class,
        MoveNotesOfProjectCommand::class,
    ],
    tools: [
        IndexNotesTool::class,
        ReadNoteTool::class,
        CreateNoteTool::class,
        UpdateNoteTool::class,
        DeleteNoteTool::class,
    ],
    pages: [NotesIndexPage::class, NoteShowPage::class, ChatNotesPage::class, ChatNotePage::class],
    extensions: [
        NewNoteSpotlight::class,
        NoteCard::class,
        NoteOverviewSection::class,
        NotePanelItemSource::class,
        NoteTextMenuExtension::class,
        ProjectNoteMover::class,
        ReadNoteMark::class,
    ],
)]
final readonly class NotesDomain implements Domain
{
    #[Override]
    public function title(): string
    {
        return __('notes.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('notes.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [AgentsDomain::class, InboxesDomain::class, ProjectsDomain::class],
            optional: [ChatDomain::class, TagsDomain::class],
        );
    }

    #[Override]
    public function listeners(): array
    {
        return [ProjectFolderLinked::class => [JoinNotesOfLinkedProject::class]];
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
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'notes.index',
                __('notes.navigation.label'),
                Icon::Note,
                section: NavigationSection::Knowledge,
                position: 25,
                words: [__('notes.navigation.words')],
            ),
        );
    }
}
