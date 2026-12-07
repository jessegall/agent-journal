<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\RoomNote;

use App\Actors\ActorReference;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\ReceiptPartition;
use App\Bus\Command;
use Tests\Fixtures\Modules\Notes\Policies\NoteWorkPolicy;

/**
 * Writes a note for a room of these members, receipted in a partition of its members alone, never its title.
 *
 * @extends Command<int>
 */
#[HandledBy(CapacityNoteHandler::class)]
#[Authorize(NoteWorkPolicy::class, AccessType::Create)]
#[ReceiptPartition(['members'])]
final readonly class CapacityNoteCommand extends Command
{
    /**
     * @param  list<ActorReference>  $members
     */
    public function __construct(public array $members, public string|null $title = null) {}
}
