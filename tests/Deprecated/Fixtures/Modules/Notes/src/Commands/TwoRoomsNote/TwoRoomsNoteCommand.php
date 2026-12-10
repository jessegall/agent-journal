<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Commands\TwoRoomsNote;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\Command;

/**
 * Writes the notes of two rooms in one request, each room a child receipted in its own partition.
 *
 * @extends Command<list<int>>
 */
final readonly class TwoRoomsNoteCommand extends Command
{
    /**
     * @param  list<ActorReference>  $first
     * @param  list<ActorReference>  $second
     */
    public function __construct(public array $first, public array $second) {}
}
