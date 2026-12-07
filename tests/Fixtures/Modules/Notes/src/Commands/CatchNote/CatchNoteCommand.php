<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\CatchNote;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Command;
use Tests\Fixtures\Modules\Notes\Policies\NoteWorkPolicy;

/**
 * Writes its own note, then yields a failing note and catches its failure.
 *
 * @extends Command<int>
 */
#[HandledBy(CatchNoteHandler::class)]
#[Authorize(NoteWorkPolicy::class, AccessType::Create)]
final readonly class CatchNoteCommand extends Command
{
    public function __construct(public string $text) {}
}
