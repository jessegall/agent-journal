<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\RoomNote;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\Attributes\ReceiptPartition;
use App\Deprecated\Bus\Command;

/**
 * Writes a note for a room of these members, receipted in a partition of its members alone, never its title.
 *
 * @extends Command<int>
 */
#[ReceiptPartition(['members'])]
final readonly class CapacityNoteCommand extends Command
{
    /**
     * @param  list<ActorReference>  $members
     */
    public function __construct(public array $members, public string|null $title = null) {}
}
