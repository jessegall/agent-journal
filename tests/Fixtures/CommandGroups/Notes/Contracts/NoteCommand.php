<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandGroups\Notes\Contracts;

use Tests\Fixtures\CommandGroups\Notes\NoteEntity;

/**
 * Every command of the notes subject implements it.
 */
interface NoteCommand extends NoteEntity {}
