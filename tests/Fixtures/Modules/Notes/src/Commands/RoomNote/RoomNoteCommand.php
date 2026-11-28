<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\RoomNote;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Bus\Attributes\ReceiptPartition;
use App\Support\ActorReference;
use App\Support\Command;
use Tests\Fixtures\Modules\Notes\Policies\NoteWorkPolicy;

/**
 * Writes a note for a room of these members, receipted in a partition of its members alone, never its title.
 *
 * @extends Command<int>
 */
#[Authorize(NoteWorkPolicy::class, AccessType::Create)]
#[ReceiptPartition(['members'])]
final readonly class RoomNoteCommand extends Command
{
    /**
     * @param  list<ActorReference>  $members
     */
    public function __construct(public array $members, public string|null $title = null) {}
}
