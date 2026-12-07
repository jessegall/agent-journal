<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\ClearNotes;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Command;
use Tests\Fixtures\Modules\Notes\Policies\NoteWorkPolicy;

/**
 * @extends Command<null>
 */
#[HandledBy(ClearNotesHandler::class)]
#[Authorize(NoteWorkPolicy::class, AccessType::Delete)]
final readonly class ClearNotesCommand extends Command
{
    public function __construct() {}
}
