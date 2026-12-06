<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandGroups\Notes\Commands\TagNote;

use Tests\Fixtures\CommandGroups\Notes\NoteCommand;
use Tests\Fixtures\CommandGroups\Tags\TagEntity;

/**
 * Tags a note: a notes command that wrongly claims to belong to the tags subject too.
 *
 * @extends NoteCommand<null>
 */
final readonly class TagNoteCommand extends NoteCommand implements TagEntity {}
