<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Menus;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\RecordMenu;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsDomain;
use Domain\TestExtension\Commands\StartNotesChat\StartNotesChatCommand;

/**
 * Adds a step to the menu of a project: a chat about the notes, with an agent that works in that project.
 */
#[ExtendsMenu(RecordMenu::KEY)]
#[RequiresOptionalDomain(ProjectsDomain::class)]
final readonly class NotesProjectMenuExtension extends NotesMenuExtension
{
    public function __construct()
    {
        parent::__construct(Project::class, StartNotesChatCommand::class, 'project', __('test_extension.start_chat'));
    }
}
