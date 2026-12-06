<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandGroups\Notes\Commands\TagNote;

use App\Bus\Command;
use Tests\Fixtures\CommandGroups\Notes\Contracts\NoteCommand;
use Tests\Fixtures\CommandGroups\Tags\TagEntity;

/**
 * Tags a note: a notes command that wrongly claims to belong to the tags subject too.
 *
 * @extends Command<null>
 */
final readonly class TagNoteCommand extends Command implements NoteCommand, TagEntity {}
