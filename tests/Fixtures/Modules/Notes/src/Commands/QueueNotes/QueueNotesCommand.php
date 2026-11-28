<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\QueueNotes;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Support\Command;
use Tests\Fixtures\Modules\Notes\Policies\NoteWorkPolicy;

/**
 * Writes its own note now and queues one note for each text, the last failing after its write when asked.
 *
 * @extends Command<int>
 */
#[Authorize(NoteWorkPolicy::class, AccessType::Create)]
final readonly class QueueNotesCommand extends Command
{
    /**
     * @param  list<string>  $later
     */
    public function __construct(public string $text, public array $later, public bool $failsLast = false) {}
}
