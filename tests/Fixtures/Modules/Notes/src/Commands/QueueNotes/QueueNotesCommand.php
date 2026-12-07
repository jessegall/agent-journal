<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\QueueNotes;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Command;
use Tests\Fixtures\Modules\Notes\Policies\NoteWorkPolicy;

/**
 * Writes its own note now and queues one note for each text, the last failing after its write when asked.
 *
 * @extends Command<int>
 */
#[HandledBy(QueueNotesHandler::class)]
#[Authorize(NoteWorkPolicy::class, AccessType::Create)]
final readonly class QueueNotesCommand extends Command
{
    /**
     * @param  list<string>  $later
     */
    public function __construct(public string $text, public array $later, public bool $failsLast = false) {}
}
